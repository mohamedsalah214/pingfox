<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServerMetric extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'server_id',
        'recorded_at',
        'cpu_percent',
        'load_1',
        'ram_percent',
        'swap_percent',
        'disk_percent',
        'net_rx_bps',
        'net_tx_bps',
    ];

    protected function casts(): array
    {
        return [
            'recorded_at' => 'datetime',
            'cpu_percent' => 'float',
            'load_1' => 'float',
            'ram_percent' => 'float',
            'swap_percent' => 'float',
            'disk_percent' => 'float',
            'net_rx_bps' => 'integer',
            'net_tx_bps' => 'integer',
        ];
    }

    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }
}
