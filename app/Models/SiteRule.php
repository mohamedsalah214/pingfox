<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** "Alert me when orders.today < 1" — checked on every report. */
class SiteRule extends Model
{
    public const OPERATORS = ['>', '>=', '<', '<=', '=', '!='];

    protected $fillable = ['metric_key', 'operator', 'threshold', 'is_active'];

    protected $attributes = [
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'threshold' => 'float',
            'is_active' => 'boolean',
            'is_alerting' => 'boolean',
            'last_triggered_at' => 'datetime',
        ];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function matches(float $value): bool
    {
        return match ($this->operator) {
            '>' => $value > $this->threshold,
            '>=' => $value >= $this->threshold,
            '<' => $value < $this->threshold,
            '<=' => $value <= $this->threshold,
            '=' => abs($value - $this->threshold) < 1e-9,
            '!=' => abs($value - $this->threshold) >= 1e-9,
            default => false,
        };
    }

    public function describe(?string $label = null): string
    {
        $threshold = rtrim(rtrim(number_format($this->threshold, 4, '.', ''), '0'), '.');

        return ($label ?? $this->metric_key).' '.$this->operator.' '.$threshold;
    }
}
