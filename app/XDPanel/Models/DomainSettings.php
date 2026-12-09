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

    public function limit(): int
    {
        return $this->domain_limit ?? (int) config('xdpanel.domains.default_limit', 1);
    }

    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }
}
