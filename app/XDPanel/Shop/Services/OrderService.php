<?php

namespace Pterodactyl\XDPanel\Shop\Services;

use Illuminate\Support\Str;
use Pterodactyl\Models\User;
use Pterodactyl\XDPanel\Models\Plan;
use Illuminate\Support\Facades\Auth;
use Pterodactyl\XDPanel\Shop\Models\Order;
use Pterodactyl\Exceptions\DisplayException;
use Pterodactyl\XDPanel\Shop\Enums\OrderStatus;
use Pterodactyl\XDPanel\Shop\Models\ShopSettings;
use Pterodactyl\XDPanel\Shop\Jobs\ProvisionOrderJob;

class OrderService
{
    public function assertShopOpen(): ShopSettings
    {
        $settings = ShopSettings::instance();
        if (!$settings->isOpen()) {
            throw new DisplayException('Toko sedang tidak tersedia. Coba lagi nanti.');
        }

        return $settings;
    }

    public function createDraft(Plan $plan, array $input, ?User $user = null): Order
    {
        $this->assertShopOpen();
        if (!$plan->is_active) {
            throw new DisplayException('Paket ini tidak tersedia.');
        }

        $user ??= Auth::user();

        $order = new Order();
        $order->plan_id = $plan->id;
        $order->amount = $plan->price;
        $order->status = OrderStatus::DRAFT;

        if ($user) {
            $order->user_id = $user->id;
            $order->requested_username = $user->username;
            $order->guest_email = $user->email;
        } else {
            $username = Str::lower(trim((string) ($input['username'] ?? '')));
            $this->validateUsernameAvailable($username);
            $password = (string) ($input['password'] ?? '');
            if (strlen($password) < 8) {
                throw new DisplayException('Password minimal 8 karakter.');
            }
            $order->requested_username = $username;
            $order->guest_password_encrypted = encrypt($password);
            $email = trim((string) ($input['email'] ?? ''));
            $domain = config('xdpanel.shop.email_domain', 'gmail.com');
            $order->guest_email = $email !== '' ? $email : "{$username}@{$domain}";
        }

        $order->server_name = $this->serverName($plan, $order->requested_username, $input['server_name'] ?? null);
        $order->save();

        return $order;
    }

    public function attachPayment(Order $order, string $paymentMethodId, ?string $paymentLabel = null): Order
    {
        if (!$order->isPayable()) {
            throw new DisplayException('Invoice ini tidak bisa dibayar lagi.');
        }

        if (!ShopSettings::instance()->isReady()) {
            throw new DisplayException('Pembayaran belum siap. Admin harus mengisi API key CekPay di Shop settings.');
        }

        $client = CekPayClient::make();
        $payload = [
            'amount' => $order->amount,
            'reference_id' => $order->uuid,
            'payment_method_id' => $paymentMethodId,
        ];

        $response = $client->createTransaction($payload, $order->idempotency_key);
        $norm = CekPayClient::normalizeTransaction($response);

        $order->fill([
            'status' => OrderStatus::PENDING_PAYMENT,
            'cekpay_transaction_id' => $norm['id'],
            'payment_method_id' => $paymentMethodId,
            'payment_method_label' => $paymentLabel,
            'expected_amount' => $norm['expected_amount'],
            'unique_code' => $norm['unique_code'],
            'checkout_url' => $norm['checkout_url'],
            'payment_display' => is_array($norm['display']) ? $norm['display'] : null,
            'payment_payload' => $norm['raw'],
            'expires_at' => $norm['expires_at'] ? now()->parse($norm['expires_at']) : now()->addHours(24),
        ]);
        $order->save();

        return $order->fresh(['plan']);
    }

    public function syncPaymentStatus(Order $order): Order
    {
        if (empty($order->cekpay_transaction_id)) {
            return $order;
        }

        $norm = CekPayClient::normalizeTransaction(
            CekPayClient::make()->getTransaction($order->cekpay_transaction_id)
        );

        if ($norm['status'] === 'PAID' && $order->status === OrderStatus::PENDING_PAYMENT) {
            $order->status = OrderStatus::PAID;
            $order->paid_at = now();
            $order->expected_amount = $norm['expected_amount'];
            $order->save();
            $this->queueProvision($order);
        } elseif (in_array($norm['status'], ['EXPIRED', 'CANCELLED', 'FAILED', 'REJECTED'], true)) {
            $order->status = match ($norm['status']) {
                'EXPIRED' => OrderStatus::EXPIRED,
                'CANCELLED' => OrderStatus::CANCELLED,
                default => OrderStatus::FAILED,
            };
            $order->save();
        }

        return $order->fresh(['plan', 'user']);
    }

    public function markPaidAndProvision(Order $order): void
    {
        if ($order->status === OrderStatus::COMPLETED) {
            return;
        }
        if (!in_array($order->status, [OrderStatus::PAID, OrderStatus::PENDING_PAYMENT], true)) {
            $order->status = OrderStatus::PAID;
            $order->paid_at = $order->paid_at ?? now();
            $order->save();
        }
        $this->queueProvision($order->fresh());
    }

    public function queueProvision(Order $order): void
    {
        if ($order->status !== OrderStatus::PAID) {
            return;
        }
        ProvisionOrderJob::dispatch($order->id);
    }

    public function validateUsernameAvailable(string $username): void
    {
        $username = Str::lower($username);
        if (!preg_match('/^[a-z0-9_]{2,32}$/', $username)) {
            throw new DisplayException('Username: 2–32 karakter, huruf kecil, angka, underscore.');
        }
        if (User::query()->where('username', $username)->exists()) {
            throw new DisplayException('Username sudah dipakai.');
        }
    }

    /**
     * @return array<int, string>
     */
    public function suggestUsernames(string $username): array
    {
        $base = preg_replace('/[^a-z0-9_]/', '', Str::lower($username)) ?: 'user';
        $candidates = [$base . '1', $base . '_xd', $base . random_int(10, 99)];
        $out = [];
        foreach ($candidates as $c) {
            if (strlen($c) > 32) {
                $c = substr($c, 0, 32);
            }
            if (!User::query()->where('username', $c)->exists()) {
                $out[] = $c;
            }
        }

        return array_values(array_unique($out));
    }

    private function serverName(Plan $plan, string $username, ?string $custom): string
    {
        if ($custom && preg_match('/^[a-zA-Z0-9._ -]{1,40}$/', $custom)) {
            return $custom;
        }
        $tpl = $plan->server_name_template ?: '{user}-{plan}';
        $name = str_replace(
            ['{user}', '{plan}', '{username}'],
            [$username, $plan->slug, $username],
            $tpl
        );
        $name = preg_replace('/[^a-zA-Z0-9._ -]/', '', $name) ?: $username;

        return Str::limit($name, 40, '');
    }
}