<?php

namespace App\Actions\Monitoring;

use App\Models\MonitorDailyStat;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class RollupDailyStats
{
    public function handle(CarbonImmutable $from, CarbonImmutable $to): int
    {
        $rows = DB::table('monitor_hourly_stats')
            ->where('hour_start', '>=', $from)
            ->where('hour_start', '<', $to)
            ->groupByRaw('monitor_id, hour_start::date')
            ->selectRaw("
                monitor_id,
                hour_start::date AS day,
                sum(total_checks) AS total_checks,
                sum(successful_checks) AS successful_checks,
                round(
                    sum(avg_response_time_ms * total_checks)::numeric
                    / nullif(sum(total_checks), 0)
                )::int AS avg_response_time_ms,
                min(min_response_time_ms)::int AS min_response_time_ms,
                max(max_response_time_ms)::int AS max_response_time_ms,
                sum(downtime_seconds) AS downtime_seconds
            ")
            ->get();

        if ($rows->isEmpty()) {
            return 0;
        }

        $now = CarbonImmutable::now();

        $payload = $rows->map(fn ($row) => [
            'monitor_id' => (int) $row->monitor_id,
            'day' => $row->day,
            'total_checks' => (int) $row->total_checks,
            'successful_checks' => (int) $row->successful_checks,
            'avg_response_time_ms' => $row->avg_response_time_ms,
            'min_response_time_ms' => $row->min_response_time_ms,
            'max_response_time_ms' => $row->max_response_time_ms,
            'downtime_seconds' => (int) $row->downtime_seconds,
            'created_at' => $now,
            'updated_at' => $now,
        ])->all();

        MonitorDailyStat::upsert(
            $payload,
            ['monitor_id', 'day'],
            [
                'total_checks',
                'successful_checks',
                'avg_response_time_ms',
                'min_response_time_ms',
                'max_response_time_ms',
                'downtime_seconds',
                'updated_at',
            ]
        );

        return count($payload);
    }
}