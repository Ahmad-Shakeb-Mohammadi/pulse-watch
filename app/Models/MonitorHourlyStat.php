<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MonitorHourlyStat extends Model
{
    protected $fillable = [
        'hour_start',
        'total_checks',
        'successful_checks',
        'avg_response_time_ms',
        'min_response_time_ms',
        'max_response_time_ms',
        'downtime_seconds',
    ];

    protected function casts(): array
    {
        return [
            'hour_start' => 'datetime',
            'total_checks' => 'integer',
            'successful_checks' => 'integer',
            'avg_response_time_ms' => 'integer',
            'min_response_time_ms' => 'integer',
            'max_response_time_ms' => 'integer',
            'downtime_seconds' => 'integer',
        ];
    }

    public function monitor(): BelongsTo
    {
        return $this->belongsTo(Monitor::class);
    }

    public function uptimePercent(): float
    {
        return $this->total_checks === 0
            ? 0.0
            : round(($this->successful_checks / $this->total_checks) * 100, 2);
    }
}