<?php

namespace Pterodactyl\XDPanel\Models;

use Carbon\CarbonImmutable;
use Pterodactyl\Models\Server;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Langganan paket untuk satu server.
 *
 * @property int $id
 * @property int $server_id
 * @property int|null $plan_id
 * @property string $plan_name
 * @property int $price
 * @property string $billing_period
 * @property CarbonImmutable|null $starts_at
 * @property CarbonImmutable|null $expires_at
 * @property CarbonImmutable|null $suspended_at
 * @property CarbonImmutable|null $last_renewed_at
 * @property Server $server
 * @property Plan|null $plan
 */
class Subscription extends Model
{
    public const STATUS_ACTIVE = 'active';
    public const STATUS_EXPIRING = 'expiring';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_SUSPENDED = 'suspended';
    /** Sudah diperpanjang, tetapi server yang disuspend sistem belum berhasil diaktifkan (mis. Wings offline). */
    public const STATUS_REACTIVATING = 'reactivating';

    /** Berapa hari sebelum habis status berubah jadi "segera habis". */
    public const EXPIRING_DAYS = 7;

    protected $table = 'platform_subscriptions';

    protected $guarded = ['id', 'created_at', 'updated_at'];

    protected $casts = [
        'price' => 'integer',
        'starts_at' => 'immutable_datetime',
        'expires_at' => 'immutable_datetime',
        'suspended_at' => 'immutable_datetime',
        'last_renewed_at' => 'immutable_datetime',
    ];

    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function isExpired(): bool
    {
        return !is_null($this->expires_at) && $this->expires_at->isPast();
    }

    public function status(): string
    {
        if ($this->isExpired()) {
            return $this->suspended_at ? self::STATUS_SUSPENDED : self::STATUS_EXPIRED;
        }

        if ($this->suspended_at) {
            return self::STATUS_REACTIVATING;
        }

        if ($this->expires_at && $this->expires_at->lte(CarbonImmutable::now()->addDays(self::EXPIRING_DAYS))) {
            return self::STATUS_EXPIRING;
        }

        return self::STATUS_ACTIVE;
    }

    public static function statusLabel(string $status): string
    {
        return match ($status) {
            self::STATUS_ACTIVE => 'Aktif',
            self::STATUS_EXPIRING => 'Segera habis',
            self::STATUS_EXPIRED => 'Kedaluwarsa',
            self::STATUS_SUSPENDED => 'Disuspend (kedaluwarsa)',
            self::STATUS_REACTIVATING => 'Menunggu aktif kembali',
            default => $status,
        };
    }

    /** Sisa hari kalender sampai tanggal habis (0 = habis hari ini, negatif = sudah lewat); null jika tanpa batas. */
    public function daysLeft(): ?int
    {
        if (is_null($this->expires_at)) {
            return null;
        }

        return (int) CarbonImmutable::today()->diffInDays($this->expires_at->startOfDay(), false);
    }

    /** Tanggal habis berikutnya bila diperpanjang $periods periode dari $from. */
    public static function addPeriods(CarbonImmutable $from, string $period, int $periods = 1): CarbonImmutable
    {
        return match ($period) {
            'quarterly' => $from->addMonthsNoOverflow(3 * $periods),
            'yearly' => $from->addYearsNoOverflow($periods),
            default => $from->addMonthsNoOverflow($periods),
        };
    }

    /** Tanggal dalam bahasa Indonesia, mis. "9 Desember 2026". */
    public static function formatDate(?CarbonImmutable $date, string $format = 'j F Y'): string
    {
        return $date ? $date->locale('id')->translatedFormat($format) : '—';
    }

    public function formattedPrice(): string
    {
        return 'Rp' . number_format($this->price, 0, ',', '.');
    }

    public function periodLabel(): string
    {
        return match ($this->billing_period) {
            'monthly' => '/bulan',
            'quarterly' => '/3 bulan',
            'yearly' => '/tahun',
            default => '/' . $this->billing_period,
        };
    }
}
