<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Something that happened on a site: a failed payment, a big order, a deploy… */
class SiteEvent extends Model
{
    public const LEVELS = ['info', 'success', 'warning', 'error'];

    public $timestamps = false;

    protected $fillable = ['level', 'title', 'body', 'data', 'occurred_at'];

    protected function casts(): array
    {
        return [
            'data' => 'array',
            'occurred_at' => 'datetime',
        ];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function icon(): string
    {
        return match ($this->level) {
            'success' => 'bi-check-circle-fill text-emerald-500',
            'warning' => 'bi-exclamation-triangle-fill text-amber-500',
            'error' => 'bi-x-octagon-fill text-rose-500',
            default => 'bi-info-circle-fill text-sky-500',
        };
    }
}
