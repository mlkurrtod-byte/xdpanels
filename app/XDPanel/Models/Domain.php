<?php

namespace Pterodactyl\XDPanel\Models;

use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\Allocation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * XD Panel: custom domain yang diarahkan ke port milik server.
 *
 * Alur status:
 *   pending  → DNS belum benar / belum diverifikasi
 *   verified → DNS & TXT cocok, menunggu sertifikat SSL dari node
 *   active   → node melaporkan sertifikat aktif, domain sudah melayani trafik
 *   disabled → fitur custom domain di server dimatikan / server disuspend
 *
 * @property int $id
 * @property int $server_id
 * @property int|null $allocation_id
 * @property string $domain
 * @property bool $force_https
 * @property bool $hsts
 * @property string $verify_token
 * @property CarbonImmutable|null $dns_ok_at
 * @property CarbonImmutable|null $verified_at
 * @property CarbonImmutable|null $ssl_active_at
 * @property CarbonImmutable|null $last_checked_at
 * @property string|null $last_error
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 * @property Server $server
 * @property Allocation|null $allocation
 */
class Domain extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_VERIFIED = 'verified';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_DISABLED = 'disabled';

    protected $table = 'platform_domains';

    protected $fillable = ['domain', 'allocation_id', 'force_https', 'hsts'];

    protected $hidden = ['verify_token'];

    protected $casts = [
        'server_id' => 'integer',
        'allocation_id' => 'integer',
        'force_https' => 'boolean',
        'hsts' => 'boolean',
        'dns_ok_at' => 'immutable_datetime',
        'verified_at' => 'immutable_datetime',
        'ssl_active_at' => 'immutable_datetime',
        'last_checked_at' => 'immutable_datetime',
        'created_at' => 'immutable_datetime',
        'updated_at' => 'immutable_datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Domain $domain) {
            $domain->verify_token ??= Str::lower(Str::random(32));
        });
    }

    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }

    public function allocation(): BelongsTo
    {
        return $this->belongsTo(Allocation::class);
    }

    /** Allocation tujuan: yang dipilih user, atau allocation utama server. */
    public function targetAllocation(): ?Allocation
    {
        return $this->allocation ?? $this->server->allocation;
    }

    /** Nama record TXT untuk verifikasi kepemilikan, mis. _xdpanel.app.example.com */
    public function txtName(): string
    {
        return config('xdpanel.domains.txt_prefix', '_xdpanel') . '.' . $this->domain;
    }

    public function txtValue(): string
    {
        return 'xdpanel-verify=' . $this->verify_token;
    }

    public function status(bool $featureEnabled): string
    {
        if (!$featureEnabled || $this->server->isSuspended()) {
            return self::STATUS_DISABLED;
        }
        if ($this->verified_at && $this->ssl_active_at) {
            return self::STATUS_ACTIVE;
        }

        return $this->verified_at ? self::STATUS_VERIFIED : self::STATUS_PENDING;
    }

    /**
     * Validasi nama domain: huruf kecil, minimal satu titik, tanpa wildcard/IP/port/path.
     */
    public static function isValidHostname(string $domain): bool
    {
        if (strlen($domain) > 253 || filter_var($domain, FILTER_VALIDATE_IP)) {
            return false;
        }

        return (bool) preg_match('/^(?=.{4,253}$)(?!-)([a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/', $domain);
    }

    /** Rapikan input user: hapus skema, path, titik akhir, spasi; huruf kecil; IDN → punycode. */
    public static function normalize(string $input): string
    {
        $domain = trim(Str::lower($input));
        $domain = preg_replace('#^[a-z]+://#', '', $domain);
        $domain = preg_replace('#[/?\#].*$#', '', $domain);
        $domain = rtrim($domain, '.');

        if (function_exists('idn_to_ascii') && preg_match('/[^\x20-\x7e]/', $domain)) {
            $domain = idn_to_ascii($domain, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46) ?: $domain;
        }

        return $domain;
    }
}
