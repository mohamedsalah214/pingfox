<?php

namespace App\Models;

use App\Enums\MonitorStatus;
use App\Enums\MonitorType;
use Database\Factories\MonitorFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * @property MonitorType $type
 * @property MonitorStatus $status
 * @property-read string|null $target
 */
class Monitor extends Model
{
    /** @use HasFactory<MonitorFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'type',
        'url',
        'host',
        'port',
        'method',
        'keyword',
        'keyword_should_exist',
        'accepted_status_codes',
        'interval_seconds',
        'timeout_seconds',
        'retries',
        'verify_ssl',
        'ssl_alert_days',
        'grace_seconds',
        'domain_alert_days',
        'is_active',
    ];

    protected $attributes = [
        'status' => 'pending',
        'method' => 'GET',
        'accepted_status_codes' => '200-399',
        'keyword_should_exist' => true,
        'interval_seconds' => 60,
        'timeout_seconds' => 10,
        'retries' => 0,
        'verify_ssl' => true,
        'ssl_alert_days' => 14,
        'grace_seconds' => 60,
        'domain_alert_days' => 30,
        'is_active' => true,
        'consecutive_failures' => 0,
    ];

    protected function casts(): array
    {
        return [
            'type' => MonitorType::class,
            'status' => MonitorStatus::class,
            'port' => 'integer',
            'keyword_should_exist' => 'boolean',
            'interval_seconds' => 'integer',
            'timeout_seconds' => 'integer',
            'retries' => 'integer',
            'verify_ssl' => 'boolean',
            'ssl_alert_days' => 'integer',
            'is_active' => 'boolean',
            'consecutive_failures' => 'integer',
            'last_response_time_ms' => 'integer',
            'last_checked_at' => 'datetime',
            'next_check_at' => 'datetime',
            'status_changed_at' => 'datetime',
            'ssl_expires_at' => 'datetime',
            'ssl_checked_at' => 'datetime',
            'ssl_alerted_at' => 'datetime',
            'grace_seconds' => 'integer',
            'last_pushed_at' => 'datetime',
            'domain_alert_days' => 'integer',
            'domain_expires_at' => 'datetime',
            'domain_checked_at' => 'datetime',
            'domain_alerted_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Monitor $monitor) {
            if (! $monitor->is_active) {
                $monitor->status = MonitorStatus::Paused;
            }

            $monitor->preparePush();
        });

        static::updating(function (Monitor $monitor) {
            if ($monitor->isDirty('is_active')) {
                if ($monitor->is_active) {
                    $monitor->status = MonitorStatus::Pending;
                    $monitor->consecutive_failures = 0;
                    $monitor->next_check_at = null;
                } else {
                    $monitor->status = MonitorStatus::Paused;
                }
            }

            // A changed target should be checked right away.
            if ($monitor->isDirty(['type', 'url', 'host', 'port', 'keyword', 'method'])) {
                $monitor->next_check_at = null;
                $monitor->ssl_checked_at = null;
                $monitor->domain_checked_at = null;
            }

            // A new period or grace time moves the deadline of the next ping.
            if ($monitor->isPush() && $monitor->isDirty(['interval_seconds', 'grace_seconds'])) {
                $monitor->next_check_at = null;
            }

            $monitor->preparePush();
        });
    }

    /* ------------------------------------------------------------------ */
    /* Relations                                                          */
    /* ------------------------------------------------------------------ */

    public function heartbeats(): HasMany
    {
        return $this->hasMany(Heartbeat::class);
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(Incident::class);
    }

    public function notificationChannels(): BelongsToMany
    {
        return $this->belongsToMany(NotificationChannel::class);
    }

    public function statusPages(): BelongsToMany
    {
        return $this->belongsToMany(StatusPage::class);
    }

    public function maintenanceWindows(): BelongsToMany
    {
        return $this->belongsToMany(MaintenanceWindow::class);
    }

    /* ------------------------------------------------------------------ */
    /* Scopes                                                             */
    /* ------------------------------------------------------------------ */

    /** Active monitors whose next check is due. */
    public function scopeDue(Builder $query): void
    {
        $query->where('is_active', true)
            ->where(fn (Builder $q) => $q->whereNull('next_check_at')->orWhere('next_check_at', '<=', now()));
    }

    /** Adds `heartbeats_total` / `heartbeats_up` counts for the last N hours (no N+1 in lists). */
    public function scopeWithUptime(Builder $query, int $hours = 24): void
    {
        $since = now()->subHours($hours);

        $query->withCount([
            'heartbeats as heartbeats_total' => fn ($q) => $q->where('checked_at', '>=', $since),
            'heartbeats as heartbeats_up' => fn ($q) => $q->where('checked_at', '>=', $since)->where('is_up', true),
        ]);
    }

    /* ------------------------------------------------------------------ */
    /* Helpers                                                            */
    /* ------------------------------------------------------------------ */

    protected function target(): Attribute
    {
        return Attribute::get(fn () => match ($this->type) {
            MonitorType::Http, MonitorType::Keyword => $this->url,
            MonitorType::Port => "{$this->host}:{$this->port}",
            MonitorType::Ping => $this->host,
            MonitorType::Push => $this->push_token ? 'push/'.Str::limit($this->push_token, 8, '…') : null,
            default => null,
        });
    }

    public function isPush(): bool
    {
        return $this->type === MonitorType::Push;
    }

    /**
     * Cron job monitors need a token, and are never checked right away:
     * they wait one full period (plus grace) for the next ping.
     */
    protected function preparePush(): void
    {
        if (! $this->isPush()) {
            return;
        }

        if (blank($this->push_token)) {
            $this->issuePushToken();
        }

        if ($this->next_check_at === null) {
            $this->next_check_at = $this->pushDeadline();
        }
    }

    /** A new random token for the push URL (the old URL stops working). */
    public function issuePushToken(): string
    {
        return $this->push_token = Str::random(32);
    }

    /** The URL the cron job calls on every run. */
    public function pushUrl(): ?string
    {
        return $this->push_token ? route('push', $this->push_token) : null;
    }

    /** When the next ping is due at the latest: one period plus the grace time. */
    public function pushDeadline(?\Carbon\CarbonInterface $from = null): \Carbon\CarbonInterface
    {
        return ($from ?? now())->copy()->addSeconds($this->interval_seconds + $this->grace_seconds);
    }

    public function usesUrl(): bool
    {
        return $this->type?->usesUrl() ?? false;
    }

    public function isHttps(): bool
    {
        return $this->usesUrl() && str_starts_with(strtolower((string) $this->url), 'https://');
    }

    public function urlHost(): ?string
    {
        return parse_url((string) $this->url, PHP_URL_HOST) ?: null;
    }

    public function urlPort(): int
    {
        return (int) (parse_url((string) $this->url, PHP_URL_PORT) ?: 443);
    }

    /** Accepts rules such as "200-299", "200-299,301" or "200". */
    public function acceptsStatusCode(int $code): bool
    {
        $rules = trim((string) $this->accepted_status_codes) ?: '200-399';

        foreach (explode(',', $rules) as $rule) {
            $rule = trim($rule);

            if ($rule === '') {
                continue;
            }

            if (str_contains($rule, '-')) {
                [$min, $max] = array_map('intval', explode('-', $rule, 2));

                if ($code >= $min && $code <= $max) {
                    return true;
                }
            } elseif ((int) $rule === $code) {
                return true;
            }
        }

        return false;
    }

    /** Uptime percentage for the last N hours, or null when there is no data. */
    public function uptimePercentage(int $hours): ?float
    {
        $row = $this->heartbeats()
            ->where('checked_at', '>=', now()->subHours($hours))
            ->selectRaw('COUNT(*) as total, SUM(CASE WHEN is_up THEN 1 ELSE 0 END) as up')
            ->toBase()
            ->first();

        if (! $row || ! $row->total) {
            return null;
        }

        return round($row->up / $row->total * 100, 2);
    }

    /** Uptime from the counts added by scopeWithUptime(). */
    public function uptimeFromCounts(): ?float
    {
        if (! $this->heartbeats_total) {
            return null;
        }

        return round($this->heartbeats_up / $this->heartbeats_total * 100, 2);
    }

    public function sslDaysLeft(): ?int
    {
        if (! $this->ssl_expires_at) {
            return null;
        }

        return (int) floor(now()->diffInDays($this->ssl_expires_at, false));
    }

    /** The host whose domain registration is watched, if any (not for IPs or cron jobs). */
    public function domainHost(): ?string
    {
        $host = match ($this->type) {
            MonitorType::Http, MonitorType::Keyword => $this->urlHost(),
            MonitorType::Port, MonitorType::Ping => $this->host,
            default => null,
        };

        if (! $host || filter_var($host, FILTER_VALIDATE_IP) || ! str_contains($host, '.')) {
            return null;
        }

        // Names that are never registered: local networks and test domains.
        if (preg_match('/\.(test|localhost|local|lan|home|internal|invalid|example|arpa)$/i', $host)) {
            return null;
        }

        return strtolower($host);
    }

    public function domainDaysLeft(): ?int
    {
        if (! $this->domain_expires_at) {
            return null;
        }

        return (int) floor(now()->diffInDays($this->domain_expires_at, false));
    }

    /**
     * Inside a maintenance window right now? Lists pass the coverage read
     * once with MaintenanceWindow::coverage(), to avoid a query per monitor.
     *
     * @param  array{all: bool, ids: array<int, true>}|null  $coverage
     */
    public function inMaintenance(?array $coverage = null): bool
    {
        if ($coverage !== null) {
            return $coverage['all'] || isset($coverage['ids'][$this->id]);
        }

        return MaintenanceWindow::query()->active()->covering($this)->exists();
    }

    public function currentIncident(): ?Incident
    {
        return $this->incidents()->whereNull('resolved_at')->latest('started_at')->first();
    }

    /**
     * Channels that should receive this monitor's alerts: its own active
     * channels, or the default channels when none are attached.
     *
     * @return Collection<int, NotificationChannel>
     */
    public function alertChannels(): Collection
    {
        $channels = $this->notificationChannels()->where('is_active', true)->get();

        if ($channels->isNotEmpty()) {
            return $channels;
        }

        return NotificationChannel::query()
            ->where('is_active', true)
            ->where('is_default', true)
            ->get();
    }
}
