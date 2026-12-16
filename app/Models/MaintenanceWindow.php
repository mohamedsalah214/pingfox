<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\MaintenanceWindowFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * A planned pause (a deploy, a migration, a server move). While it runs, the
 * monitors it covers are not checked and send no alerts, and the time does
 * not count against their uptime.
 */
class MaintenanceWindow extends Model
{
    /** @use HasFactory<MaintenanceWindowFactory> */
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'starts_at',
        'ends_at',
        'all_monitors',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'all_monitors' => 'boolean',
        ];
    }

    public function monitors(): BelongsToMany
    {
        return $this->belongsToMany(Monitor::class);
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('starts_at', '<=', now())->where('ends_at', '>', now());
    }

    public function scopeUpcoming(Builder $query): void
    {
        $query->where('starts_at', '>', now());
    }

    /** Windows that cover a monitor: all-monitor ones, or ones it is attached to. */
    public function scopeCovering(Builder $query, Monitor|int $monitor): void
    {
        $id = $monitor instanceof Monitor ? $monitor->id : $monitor;

        $query->where(fn (Builder $q) => $q->where('all_monitors', true)
            ->orWhereHas('monitors', fn (Builder $m) => $m->whereKey($id)));
    }

    public function state(): string
    {
        return match (true) {
            $this->starts_at->isFuture() => 'scheduled',
            $this->ends_at->isFuture() => 'active',
            default => 'ended',
        };
    }

    public function isActive(): bool
    {
        return $this->state() === 'active';
    }

    /**
     * Which monitors are in maintenance right now, in two queries: read it
     * once per page and pass it to Monitor::inMaintenance() in lists.
     *
     * @return array{all: bool, ids: array<int, true>}
     */
    public static function coverage(): array
    {
        $active = self::query()->active()->with('monitors:id')->get();

        return [
            'all' => $active->contains('all_monitors', true),
            'ids' => array_fill_keys($active->flatMap(fn (self $window) => $window->monitors->pluck('id'))->unique()->all(), true),
        ];
    }

    /** When the latest finished window that covered this monitor ended. */
    public static function lastEndFor(Monitor $monitor): ?CarbonInterface
    {
        $end = self::query()->covering($monitor)->where('ends_at', '<=', now())->max('ends_at');

        return $end ? Carbon::parse($end) : null;
    }
}
