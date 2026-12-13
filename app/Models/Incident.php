<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Incident extends Model
{
    protected $fillable = [
        'monitor_id',
        'started_at',
        'resolved_at',
        'reason',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function monitor(): BelongsTo
    {
        return $this->belongsTo(Monitor::class);
    }

    public function isOpen(): bool
    {
        return $this->resolved_at === null;
    }

    /** Human readable duration, e.g. "3 minutes 12 seconds". */
    protected function durationLabel(): Attribute
    {
        return Attribute::get(fn () => $this->started_at?->diffForHumans(
            $this->resolved_at ?? now(),
            CarbonInterface::DIFF_ABSOLUTE,
            false,
            2,
        ));
    }
}
