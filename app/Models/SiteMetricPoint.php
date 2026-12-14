<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A metric's value at one moment (at most one point per metric per minute). */
class SiteMetricPoint extends Model
{
    public $timestamps = false;

    protected $fillable = ['site_metric_id', 'value', 'recorded_at'];

    protected function casts(): array
    {
        return [
            'value' => 'float',
            'recorded_at' => 'datetime',
        ];
    }

    public function metric(): BelongsTo
    {
        return $this->belongsTo(SiteMetric::class, 'site_metric_id');
    }
}
