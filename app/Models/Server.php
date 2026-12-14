<?php

namespace App\Models;

use App\Enums\MonitorStatus;
use Carbon\CarbonInterval;
use Database\Factories\ServerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Number;
use Illuminate\Support\Str;

/**
 * A machine that reports its own resources through the Pingfox agent.
 *
 * @property MonitorStatus $status
 */
class Server extends Model
{
    /** @use HasFactory<ServerFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'is_active',
        'cpu_threshold',
        'ram_threshold',
        'disk_threshold',
        'offline_after_seconds',
    ];

    protected $hidden = [
        'token',
        'token_hash',
    ];

    protected $attributes = [
        'status' => 'pending',
        'is_active' => true,
        'cpu_threshold' => 90,
        'ram_threshold' => 90,
        'disk_threshold' => 85,
        'offline_after_seconds' => 120,
    ];

    protected function casts(): array
    {
        return [
            'status' => MonitorStatus::class,
            'token' => 'encrypted',
            'is_active' => 'boolean',
            'cpu_threshold' => 'integer',
            'ram_threshold' => 'integer',
            'disk_threshold' => 'integer',
            'offline_after_seconds' => 'integer',
            'last_seen_at' => 'datetime',
            'status_changed_at' => 'datetime',
            'cpu_alerting' => 'boolean',
            'ram_alerting' => 'boolean',
            'disk_alerting' => 'boolean',
            'cpu_cores' => 'integer',
            'uptime_seconds' => 'integer',
            'cpu_percent' => 'float',
            'load_avg' => 'array',
            'ram_percent' => 'float',
            'ram_used' => 'integer',
            'ram_total' => 'integer',
            'swap_used' => 'integer',
            'swap_total' => 'integer',
            'disk_percent' => 'float',
            'disk_used' => 'integer',
            'disk_total' => 'integer',
            'disks' => 'array',
            'processes' => 'array',
            'net_rx_bps' => 'integer',
            'net_tx_bps' => 'integer',
            'net_rx_total' => 'integer',
            'net_tx_total' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Server $server) {
            if (blank($server->token_hash)) {
                $server->issueToken();
            }

            if (! $server->is_active) {
                $server->status = MonitorStatus::Paused;
            }
        });

        static::updating(function (Server $server) {
            if ($server->isDirty('is_active')) {
                $server->status = $server->is_active
                    ? ($server->last_seen_at ? MonitorStatus::Up : MonitorStatus::Pending)
                    : MonitorStatus::Paused;
                $server->status_changed_at = now();
            }
        });
    }

    public function metrics(): HasMany
    {
        return $this->hasMany(ServerMetric::class);
    }

    /** Generates a new agent token; the plain value is only kept encrypted. */
    public function issueToken(): string
    {
        $plain = 'pfx_'.Str::random(40);

        $this->token = $plain;
        $this->token_hash = hash('sha256', $plain);

        return $plain;
    }

    public static function findByToken(string $plain): ?self
    {
        return static::query()->where('token_hash', hash('sha256', $plain))->first();
    }

    public function hasReported(): bool
    {
        return $this->last_seen_at !== null;
    }

    public function isWindows(): bool
    {
        return str_contains(strtolower((string) $this->os), 'windows');
    }

    public function osIcon(): string
    {
        $os = strtolower((string) $this->os);

        return match (true) {
            str_contains($os, 'windows') => 'bi-windows',
            str_contains($os, 'ubuntu') => 'bi-ubuntu',
            str_contains($os, 'mac') || str_contains($os, 'darwin') => 'bi-apple',
            default => 'bi-hdd-rack',
        };
    }

    public function humanUptime(): ?string
    {
        if (! $this->uptime_seconds) {
            return null;
        }

        return CarbonInterval::seconds($this->uptime_seconds)->cascade()->forHumans(['parts' => 2, 'short' => true]);
    }

    public static function bytes(?int $bytes): string
    {
        return $bytes === null ? '—' : Number::fileSize($bytes, precision: $bytes >= 1024 ** 3 ? 1 : 0);
    }

    public static function rate(?int $bytesPerSecond): string
    {
        return $bytesPerSecond === null ? '—' : self::bytes($bytesPerSecond).'/s';
    }
}
