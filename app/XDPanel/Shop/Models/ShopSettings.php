<?php

namespace Pterodactyl\XDPanel\Shop\Models;

use Illuminate\Support\Facades\Cache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

/**
 * @property bool $shop_enabled
 * @property string $cekpay_base_url
 * @property string|null $cekpay_api_key
 * @property string|null $ptero_application_api_key
 * @property string|null $ptero_client_api_key
 * @property string|null $cekpay_webhook_secret
 * @property int|null $default_egg_id
 * @property int|null $default_location_id
 * @property int|null $default_node_id
 */
class ShopSettings extends Model
{
    protected $table = 'platform_shop_settings';

    protected $guarded = ['id', 'created_at', 'updated_at'];

    protected $casts = [
        'shop_enabled' => 'boolean',
        'default_egg_id' => 'integer',
        'default_location_id' => 'integer',
        'default_node_id' => 'integer',
    ];

  private static array $encrypted = [
        'cekpay_api_key',
        'ptero_application_api_key',
        'ptero_client_api_key',
        'cekpay_webhook_secret',
    ];

    public static function instance(): self
    {
        return Cache::remember('xd.shop.settings', 60, function () {
            $row = static::query()->first();
            if (!$row) {
                $row = static::query()->create([]);
            }

            return $row;
        });
    }

    public static function flushCache(): void
    {
        Cache::forget('xd.shop.settings');
    }

    public function putSecret(string $key, ?string $plain): void
    {
        if (!in_array($key, self::$encrypted, true)) {
            throw new \InvalidArgumentException("Unknown secret: {$key}");
        }
        if ($plain === null || $plain === '') {
            return;
        }
        $this->attributes[$key] = Crypt::encryptString($plain);
    }

    public function getDecrypted(string $key): ?string
    {
        if (!in_array($key, self::$encrypted, true)) {
            return $this->getAttribute($key);
        }
        $raw = $this->getRawOriginal($key);
        if (empty($raw)) {
            return null;
        }
        try {
            return Crypt::decryptString($raw);
        } catch (\Throwable) {
            return null;
        }
    }

    public function isReady(): bool
    {
        return $this->shop_enabled && !empty($this->getDecrypted('cekpay_api_key'));
    }
}