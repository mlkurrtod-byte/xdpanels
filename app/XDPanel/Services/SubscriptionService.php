<?php

namespace Pterodactyl\XDPanel\Services;

use Carbon\CarbonImmutable;
use Pterodactyl\Models\Server;
use Illuminate\Support\Facades\Log;
use Pterodactyl\XDPanel\Models\Plan;
use Pterodactyl\XDPanel\Models\Subscription;
use Pterodactyl\Services\Servers\SuspensionService;

/**
 * Logika langganan paket per server.
 *
 * - assign():    admin memasang / mengganti paket server.
 * - renew():     perpanjang N periode. INI titik masuk untuk payment gateway nanti:
 *                setelah pembayaran sukses cukup panggil renew($subscription) dan server
 *                yang tadinya disuspend otomatis akan aktif kembali.
 * - reconcile(): samakan status server dengan langganan (suspend bila kedaluwarsa,
 *                aktifkan lagi bila sudah diperpanjang). Dipanggil oleh command terjadwal
 *                `xd:subscriptions:enforce` dan setiap kali langganan diubah.
 *
 * Suspend yang dilakukan ADMIN secara manual tidak pernah dibuka otomatis: hanya server
 * dengan `suspended_at` (suspend karena kedaluwarsa) yang diaktifkan kembali.
 */
class SubscriptionService
{
    public const RESULT_NONE = 'none';
    public const RESULT_SUSPENDED = 'suspended';
    public const RESULT_UNSUSPENDED = 'unsuspended';

    public function __construct(private SuspensionService $suspensionService)
    {
    }

    public function assign(Server $server, Plan $plan, CarbonImmutable $startsAt, ?CarbonImmutable $expiresAt): Subscription
    {
        /** @var Subscription $subscription */
        $subscription = Subscription::query()->updateOrCreate(['server_id' => $server->id], [
            'plan_id' => $plan->id,
            'plan_name' => $plan->name,
            'price' => $plan->price,
            'billing_period' => $plan->billing_period,
            'starts_at' => $startsAt,
            'expires_at' => $expiresAt,
        ]);

        return $subscription;
    }

    /**
     * Perpanjang dari tanggal habis (atau dari sekarang bila sudah lewat), lalu sinkronkan server.
     *
     * @throws \Throwable bila server gagal diaktifkan kembali (mis. Wings offline); masa berlaku
     *                    tetap tersimpan dan command terjadwal akan mencoba lagi.
     */
    public function renew(Subscription $subscription, int $periods = 1): Subscription
    {
        $now = CarbonImmutable::now();
        $from = $subscription->expires_at && $subscription->expires_at->isFuture() ? $subscription->expires_at : $now;

        $subscription->update([
            'expires_at' => Subscription::addPeriods($from, $subscription->billing_period, max(1, $periods)),
            'last_renewed_at' => $now,
        ]);

        $this->reconcile($subscription);

        return $subscription;
    }

    /**
     * @throws \Throwable
     */
    public function reconcile(Subscription $subscription): string
    {
        $server = $subscription->server;

        if ($subscription->isExpired()) {
            // Sudah disuspend (otomatis atau oleh admin) — tidak ada yang perlu dilakukan.
            if ($subscription->suspended_at || $server->isSuspended()) {
                return self::RESULT_NONE;
            }

            $this->suspensionService->toggle($server, SuspensionService::ACTION_SUSPEND);
            $subscription->update(['suspended_at' => CarbonImmutable::now()]);
            Log::info('XD Panel: server suspended because its subscription expired.', ['server' => $server->uuid]);

            return self::RESULT_SUSPENDED;
        }

        // Masih berlaku: buka hanya suspend yang dibuat sistem ini.
        if ($subscription->suspended_at) {
            if ($server->isSuspended()) {
                $this->suspensionService->toggle($server, SuspensionService::ACTION_UNSUSPEND);
            }
            $subscription->update(['suspended_at' => null]);
            Log::info('XD Panel: server reactivated after its subscription was renewed.', ['server' => $server->uuid]);

            return self::RESULT_UNSUSPENDED;
        }

        return self::RESULT_NONE;
    }
}
