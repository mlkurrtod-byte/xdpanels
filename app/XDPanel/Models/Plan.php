<?php

namespace Pterodactyl\XDPanel\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

/**
 * XD Panel hosting plan.
 *
 * @property int $id
 * @property string $slug
 * @property string $name
 * @property string|null $tagline
 * @property int $price
 * @property string $billing_period
 * @property int $memory
 * @property int $cpu
 * @property int $disk
 * @property int $swap
 * @property int $io
 * @property int $databases
 * @property int $backups
 * @property int $allocations
 * @property int $domains
 * @property array|null $features
 * @property bool $featured
 * @property bool $is_active
 * @property int $sort
 * @property int|null $egg_id
 * @property int|null $location_id
 * @property int|null $node_id
 * @property string|null $server_name_template
 */
class Plan extends Model
{
    protected $table = 'platform_plans';

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    protected $guarded = ['id', 'created_at', 'updated_at'];

    protected $casts = [
        'price' => 'integer',
        'memory' => 'integer',
        'cpu' => 'integer',
        'disk' => 'integer',
        'swap' => 'integer',
        'io' => 'integer',
        'databases' => 'integer',
        'backups' => 'integer',
        'allocations' => 'integer',
        'domains' => 'integer',
        'features' => 'array',
        'featured' => 'boolean',
        'is_active' => 'boolean',
        'sort' => 'integer',
        'egg_id' => 'integer',
        'location_id' => 'integer',
        'node_id' => 'integer',
    ];

    public function resolveEggId(?ShopSettings $shop = null): ?int
    {
        if ($this->egg_id) {
            return $this->egg_id;
        }
        $shop ??= \Pterodactyl\XDPanel\Shop\Models\ShopSettings::instance();

        return $shop->default_egg_id;
    }

    public function resolveLocationId(?ShopSettings $shop = null): ?int
    {
        if ($this->location_id) {
            return $this->location_id;
        }
        $shop ??= \Pterodactyl\XDPanel\Shop\Models\ShopSettings::instance();

        return $shop->default_location_id;
    }

    public function resolveNodeId(?ShopSettings $shop = null): ?int
    {
        if ($this->node_id) {
            return $this->node_id;
        }
        $shop ??= \Pterodactyl\XDPanel\Shop\Models\ShopSettings::instance();

        return $shop->default_node_id;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort')->orderBy('price');
    }

    public function formattedPrice(): string
    {
        return 'Rp' . number_format($this->price, 0, ',', '.');
    }

    /** Label periode. Website publik memakai Indonesia; panel & admin memakai Inggris ($english = true). */
    public function periodLabel(bool $english = false): string
    {
        if ($english) {
            return match ($this->billing_period) {
                'monthly' => '/month',
                'quarterly' => '/3 months',
                'yearly' => '/year',
                default => '/' . $this->billing_period,
            };
        }

        return match ($this->billing_period) {
            'monthly' => '/bulan',
            'quarterly' => '/3 bulan',
            'yearly' => '/tahun',
            default => '/' . $this->billing_period,
        };
    }

    public static function formatSize(int $mb): string
    {
        return $mb >= 1024
            ? rtrim(rtrim(number_format($mb / 1024, 1, ',', '.'), '0'), ',') . ' GB'
            : $mb . ' MB';
    }

    public function cpuLabel(): string
    {
        $cores = $this->cpu / 100;

        return rtrim(rtrim(number_format($cores, 2, ',', '.'), '0'), ',') . ' vCPU';
    }
}
