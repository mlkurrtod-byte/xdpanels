<?php

namespace Pterodactyl\XDPanel\Console;

use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Pterodactyl\XDPanel\Models\Subscription;
use Pterodactyl\XDPanel\Services\SubscriptionService;

/**
 * Dijalankan scheduler Laravel (lihat app/Console/Kernel.php). Butuh cron
 * `* * * * * php artisan schedule:run` di server dan Wings yang online.
 */
class EnforceSubscriptionsCommand extends Command
{
    protected $signature = 'xd:subscriptions:enforce';

    protected $description = 'Suspend server yang langganannya kedaluwarsa dan aktifkan kembali yang sudah diperpanjang.';

    public function handle(SubscriptionService $service): int
    {
        $now = CarbonImmutable::now();

        $candidates = Subscription::query()
            ->with('server')
            ->where(function ($query) use ($now) {
                // kedaluwarsa tapi belum disuspend oleh sistem
                $query->where(fn ($q) => $q->whereNotNull('expires_at')->where('expires_at', '<=', $now)->whereNull('suspended_at'))
                    // pernah disuspend sistem dan kini sudah berlaku lagi
                    ->orWhere(fn ($q) => $q->whereNotNull('suspended_at')->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', $now)));
            })
            ->get();

        $counts = [SubscriptionService::RESULT_SUSPENDED => 0, SubscriptionService::RESULT_UNSUSPENDED => 0, 'failed' => 0];

        foreach ($candidates as $subscription) {
            try {
                $result = $service->reconcile($subscription);
                if (isset($counts[$result])) {
                    ++$counts[$result];
                }
            } catch (\Throwable $exception) {
                // Biasanya Wings offline. Dicoba lagi pada jadwal berikutnya.
                ++$counts['failed'];
                Log::warning('XD Panel: gagal menyinkronkan langganan.', [
                    'subscription' => $subscription->id,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        $this->info(sprintf(
            'Diperiksa: %d · disuspend: %d · diaktifkan kembali: %d · gagal: %d',
            $candidates->count(),
            $counts[SubscriptionService::RESULT_SUSPENDED],
            $counts[SubscriptionService::RESULT_UNSUSPENDED],
            $counts['failed'],
        ));

        return self::SUCCESS;
    }
}
