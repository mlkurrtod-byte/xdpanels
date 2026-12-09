<?php

namespace Pterodactyl\XDPanel\Shop\Services;

use Carbon\CarbonImmutable;
use Pterodactyl\Models\Egg;
use Pterodactyl\Models\User;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\Allocation;
use Pterodactyl\XDPanel\Models\Plan;
use Pterodactyl\XDPanel\Models\Subscription;
use Pterodactyl\XDPanel\Shop\Models\Order;
use Pterodactyl\Exceptions\DisplayException;
use Pterodactyl\XDPanel\Shop\Enums\OrderStatus;
use Pterodactyl\Services\Users\UserCreationService;
use Pterodactyl\Models\Objects\DeploymentObject;
use Pterodactyl\XDPanel\Shop\Models\ShopSettings;
use Pterodactyl\XDPanel\Services\SubscriptionService;
use Pterodactyl\Services\Servers\ServerCreationService;

class Provisioner
{
    public function __construct(
        private UserCreationService $userCreationService,
        private ServerCreationService $serverCreationService,
        private SubscriptionService $subscriptionService,
    ) {
    }

    public function handle(Order $order): Order
    {
        $order = Order::query()->lockForUpdate()->findOrFail($order->id);

        if ($order->status === OrderStatus::COMPLETED && $order->server_id) {
            return $order;
        }
        if (!$order->canProvision()) {
            throw new DisplayException('Pembayaran belum dikonfirmasi. Server tidak dibuat.');
        }

        $order->status = OrderStatus::PROVISIONING;
        $order->save();

        try {
            $user = $this->resolveUser($order);
            $server = $this->createServer($order, $user, $order->plan);
            $this->attachSubscription($order, $server, $order->plan);

            $order->user_id = $user->id;
            $order->server_id = $server->id;
            $order->guest_password_encrypted = null;
            $order->status = OrderStatus::COMPLETED;
            $order->provisioned_at = now();
            $order->failure_reason = null;
            $order->save();
        } catch (\Throwable $e) {
            $order->status = OrderStatus::FAILED;
            $order->failure_reason = $e->getMessage();
            $order->save();

            throw $e;
        }

        return $order->fresh(['plan', 'user', 'server']);
    }

    private function resolveUser(Order $order): User
    {
        if ($order->user_id) {
            return User::query()->findOrFail($order->user_id);
        }

        if ($order->account_user_id) {
            return User::query()->findOrFail($order->account_user_id);
        }

        $password = $order->guest_password_encrypted ? decrypt($order->guest_password_encrypted) : null;
        if (!$password) {
            throw new DisplayException('Data akun guest hilang.');
        }

        $username = $order->requested_username;
        if (User::query()->where('username', $username)->exists()) {
            throw new DisplayException('Username sudah dipakai. Hubungi admin.');
        }
        $parts = $this->nameParts($username);

        return $this->userCreationService->handle([
            'email' => $order->guest_email,
            'username' => $username,
            'name_first' => $parts[0],
            'name_last' => $parts[1],
            'password' => $password,
            'root_admin' => false,
        ]);
    }

    private function createServer(Order $order, User $user, Plan $plan): Server
    {
        $existing = Server::query()->where('external_id', $order->externalServerId())->first();
        if ($existing) {
            return $existing;
        }

        $settings = ShopSettings::instance();
        $eggId = $plan->resolveEggId($settings);
        if (!$eggId) {
            throw new DisplayException('Egg belum diatur untuk paket ini (Admin → Plans / Shop).');
        }

        /** @var Egg $egg */
        $egg = Egg::query()->with('variables')->findOrFail($eggId);
        $images = $egg->docker_images;
        $image = is_array($images) ? (reset($images) ?: $egg->docker_image) : $egg->docker_image;

        $data = [
            'external_id' => $order->externalServerId(),
            'name' => $order->server_name ?: $user->username,
            'description' => 'XD Panel shop order ' . $order->uuid,
            'owner_id' => $user->id,
            'egg_id' => $egg->id,
            'nest_id' => $egg->nest_id,
            'image' => $image,
            'startup' => $egg->startup,
            'environment' => [],
            'memory' => $plan->memory,
            'swap' => $plan->swap,
            'disk' => $plan->disk,
            'io' => $plan->io,
            'cpu' => $plan->cpu,
            'database_limit' => $plan->databases,
            'allocation_limit' => max(1, $plan->allocations),
            'backup_limit' => $plan->backups,
            'start_on_completion' => true,
            'skip_scripts' => false,
        ];

        $nodeId = $plan->resolveNodeId($settings);
        $deployment = null;

        if ($nodeId) {
            $allocation = Allocation::query()
                ->where('node_id', $nodeId)
                ->whereNull('server_id')
                ->orderBy('id')
                ->first();
            if (!$allocation) {
                throw new DisplayException('Tidak ada port kosong di node yang dikonfigurasi.');
            }
            $data['node_id'] = $nodeId;
            $data['allocation_id'] = $allocation->id;
        } else {
            $locationId = $plan->resolveLocationId($settings);
            if (!$locationId) {
                throw new DisplayException('Location node belum diatur untuk paket ini.');
            }
            $deployment = (new DeploymentObject())
                ->setDedicated(false)
                ->setLocations([$locationId])
                ->setPorts([]);
        }

        return $this->serverCreationService->handle($data, $deployment);
    }

    private function attachSubscription(Order $order, Server $server, Plan $plan): void
    {
        $starts = CarbonImmutable::now();
        $expires = Subscription::addPeriods($starts, $plan->billing_period, 1);
        $this->subscriptionService->assign($server, $plan, $starts, $expires);
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function nameParts(string $username): array
    {
        $display = ucfirst(preg_replace('/_/', ' ', $username));

        return [$display, 'User'];
    }
}