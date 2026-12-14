<?php

namespace App\Models;

use App\Enums\MonitorStatus;
use Database\Factories\SiteFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * One of your websites or apps. It sends Pingfox any numbers it likes
 * (users, orders, payments…) and events, or Pingfox pulls them from a URL.
 *
 * @property MonitorStatus $status
 */
class Site extends Model
{
    /** @use HasFactory<SiteFactory> */
    use HasFactory;

    public const MAX_METRICS = 200;

    protected $fillable = [
        'name',
        'url',
        'pull_url',
        'pull_secret',
        'pull_interval_seconds',
        'is_active',
        'offline_after_seconds',
        'notify_events',
    ];

    protected $hidden = [
        'token',
        'token_hash',
        'pull_secret',
    ];

    protected $attributes = [
        'status' => 'pending',
        'is_active' => true,
        'pull_interval_seconds' => 60,
        'offline_after_seconds' => 600,
        'notify_events' => 'error',
    ];

    protected function casts(): array
    {
        return [
            'status' => MonitorStatus::class,
            'token' => 'encrypted',
            'pull_secret' => 'encrypted',
            'is_active' => 'boolean',
            'pull_interval_seconds' => 'integer',
            'offline_after_seconds' => 'integer',
            'consecutive_failures' => 'integer',
            'next_pull_at' => 'datetime',
            'last_received_at' => 'datetime',
            'status_changed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Site $site) {
            if (blank($site->token_hash)) {
                $site->issueToken();
            }

            if (! $site->is_active) {
                $site->status = MonitorStatus::Paused;
            }
        });

        static::updating(function (Site $site) {
            if ($site->isDirty('is_active')) {
                $site->status = $site->is_active
                    ? ($site->last_received_at ? MonitorStatus::Up : MonitorStatus::Pending)
                    : MonitorStatus::Paused;
                $site->status_changed_at = now();
            }

            if ($site->isDirty('pull_url')) {
                $site->next_pull_at = null;
            }
        });
    }

    public function metrics(): HasMany
    {
        return $this->hasMany(SiteMetric::class)->orderBy('position')->orderBy('id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(SiteEvent::class)->latest('occurred_at')->latest('id');
    }

    public function rules(): HasMany
    {
        return $this->hasMany(SiteRule::class)->orderBy('id');
    }

    /** Generates a new push token; the plain value is only kept encrypted. */
    public function issueToken(): string
    {
        $plain = 'pfs_'.Str::random(40);

        $this->token = $plain;
        $this->token_hash = hash('sha256', $plain);

        return $plain;
    }

    public static function findByToken(string $plain): ?self
    {
        return static::query()->where('token_hash', hash('sha256', $plain))->first();
    }

    public function pulls(): bool
    {
        return filled($this->pull_url);
    }

    public function hasReceived(): bool
    {
        return $this->last_received_at !== null;
    }

    /** Should an event of this level send an alert? */
    public function notifiesFor(string $level): bool
    {
        return match ($this->notify_events) {
            'warning' => in_array($level, ['warning', 'error'], true),
            'error' => $level === 'error',
            default => false,
        };
    }

    public function host(): ?string
    {
        return $this->url ? (parse_url($this->url, PHP_URL_HOST) ?: $this->url) : null;
    }
}
