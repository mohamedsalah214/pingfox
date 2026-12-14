<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Number;
use Illuminate\Support\Str;

/**
 * One number a site reports, discovered the first time it arrives
 * (e.g. "orders.today"). Label, format and unit can be edited.
 */
class SiteMetric extends Model
{
    public const FORMATS = ['number', 'money', 'percent', 'bytes', 'duration'];

    protected $fillable = [
        'key',
        'label',
        'format',
        'unit',
        'is_pinned',
        'is_hidden',
        'position',
    ];

    protected function casts(): array
    {
        return [
            'is_pinned' => 'boolean',
            'is_hidden' => 'boolean',
            'position' => 'integer',
            'last_value' => 'float',
            'previous_value' => 'float',
            'last_at' => 'datetime',
            'last_point_at' => 'datetime',
        ];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function points(): HasMany
    {
        return $this->hasMany(SiteMetricPoint::class);
    }

    /** "orders.today" → "Orders today" */
    public static function labelFromKey(string $key): string
    {
        return Str::of($key)->replace(['.', '_', '-'], ' ')->squish()->ucfirst()->toString();
    }

    public function name(): string
    {
        return $this->label ?: self::labelFromKey($this->key);
    }

    /** The value as people read it, in this metric's format. */
    public function display(?float $value = null): string
    {
        $value ??= $this->last_value;

        if ($value === null) {
            return '—';
        }

        $text = match ($this->format) {
            'money' => Number::format($value, maxPrecision: 2),
            'percent' => Number::format($value, maxPrecision: 1).'%',
            'bytes' => Number::fileSize($value, precision: 1),
            'duration' => $this->duration($value),
            default => abs($value) >= 1_000_000
                ? Number::abbreviate($value, maxPrecision: 1)
                : Number::format($value, maxPrecision: 2),
        };

        return $this->unit ? trim($text.' '.$this->unit) : $text;
    }

    /** Change from the previous value, as a signed number (null when unknown). */
    public function change(?float $from = null): ?float
    {
        $from ??= $this->previous_value;

        return $from === null || $this->last_value === null ? null : $this->last_value - $from;
    }

    protected function duration(float $seconds): string
    {
        $seconds = (int) round($seconds);

        return match (true) {
            $seconds < 60 => $seconds.'s',
            $seconds < 3600 => intdiv($seconds, 60).'m '.($seconds % 60).'s',
            default => intdiv($seconds, 3600).'h '.intdiv($seconds % 3600, 60).'m',
        };
    }
}
