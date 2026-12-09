<?php

namespace Pterodactyl\XDPanel\Models;

use Pterodactyl\Models\Server;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * XD Panel: pengaturan custom domain per server.
 * Server tanpa baris di tabel ini = fitur OFF dengan limit default (config xdpanel.domains.default_limit).
 *
 * @property int $server_id
 * @property bool $enabled
 * @property int|null $domain_limit
 */
class DomainSettings extends Model
{
    protected $table = 'platform_domain_settings';

    protected $primaryKey = 'server_id';

    public $incrementing = false;

    protected $fillable = ['server_id', 'enabled', 'domain_limit'];

    protected $casts = [
        'server_id' => 'integer',
        'enabled' => 'boolean',
        'domain_limit' => 'integer',
    ];

    public static function forServer(Server $server): self
    {
        return self::query()->find($server->id) ?? new self(['server_id' => $server->id, 'enabled' => false]);
    }

    /**
     * Urutan: override admin per server -> kolom "domains" paket server -> default config.
     */
    public function limit(): int
    {
        if ($this->domain_limit !== null) {
            return $this->domain_limit;
        }

        $planLimit = Subscription::query()
            ->where('server_id', $this->server_id)
            ->join('platform_plans', 'platform_plans.id', '=', 'platform_subscriptions.plan_id')
            ->value('platform_plans.domains');

        return $planLimit !== null ? (int) $planLimit : (int) config('xdpanel.domains.default_limit', 1);
    }

    /** Sumber limit untuk ditampilkan di admin. */
    public function limitSource(): string
    {
        if ($this->domain_limit !== null) {
            return 'server override';
        }

        return Subscription::query()->where('server_id', $this->server_id)->exists() ? 'plan' : 'default';
    }

    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }
}
