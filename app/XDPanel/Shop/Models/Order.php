<?php

namespace Pterodactyl\XDPanel\Shop\Models;

use Illuminate\Support\Str;
use Pterodactyl\Models\User;
use Pterodactyl\Models\Server;
use Pterodactyl\XDPanel\Models\Plan;
use Illuminate\Database\Eloquent\Model;
use Pterodactyl\XDPanel\Shop\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $uuid
 * @property int $plan_id
 * @property int|null $user_id
 * @property string $status
 */
class Order extends Model
{
    protected $table = 'platform_orders';

    protected $guarded = ['id', 'created_at', 'updated_at'];

    protected $casts = [
        'amount' => 'integer',
        'expected_amount' => 'integer',
        'unique_code' => 'integer',
        'payment_display' => 'array',
        'payment_payload' => 'array',
        'expires_at' => 'datetime',
        'paid_at' => 'datetime',
        'provisioned_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $order) {
            if (empty($order->uuid)) {
                $order->uuid = (string) Str::uuid();
            }
            if (empty($order->idempotency_key)) {
                $order->idempotency_key = Str::random(32);
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }

    public function externalServerId(): string
    {
        return 'order:' . $this->uuid;
    }

    public function isPayable(): bool
    {
        return in_array($this->status, [OrderStatus::DRAFT, OrderStatus::PENDING_PAYMENT], true);
    }

    public function hasConfirmedPayment(): bool
    {
        return $this->paid_at !== null
            && !empty($this->cekpay_transaction_id)
            && $this->status === OrderStatus::PAID;
    }

    public function canProvision(): bool
    {
        return $this->hasConfirmedPayment() && !$this->server_id;
    }
}