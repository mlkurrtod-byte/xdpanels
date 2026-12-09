<?php

namespace Pterodactyl\XDPanel\Shop\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Pterodactyl\XDPanel\Shop\Models\Order;
use Pterodactyl\XDPanel\Shop\Services\Provisioner;

class ProvisionOrderJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public int $backoff = 30;

    public function __construct(public int $orderId)
    {
        $this->onQueue('high');
    }

    public function handle(Provisioner $provisioner): void
    {
        $order = Order::query()->find($this->orderId);
        if (!$order || !$order->canProvision()) {
            return;
        }

        try {
            $provisioner->handle($order);
        } catch (\Throwable $e) {
            Log::error('ProvisionOrderJob failed', [
                'order' => $order->uuid,
                'message' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}