<?php

namespace App\Actions\Monitoring;

use App\Models\MonitorHourlyStat;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class RollupHourlyStats
{
    public function handle(CarbonImmutable $from, CarbonImmutable $to): int
    {
        $rows = DB::table('monitor_checks as c')
            ->join('monitors as m', 'm.id', '=', 'c.monitor_id')
            ->where('c.checked_at', '>=', $from)
            ->where('c.checked_at', '<', $to)
            ->groupByRaw("c.monitor_id, date_trunc('hour', c.checked_at), m.check_interval_seconds")
            ->selectRaw("
                c.monitor_id,
                date_trunc('hour', c.checked_at) AS hour_start,
                count(*) AS total_checks,
                count(*) FILTER (WHERE c.status = 'up') AS successful_checks,
                count(*) FILTER (WHERE c.status = 'down') AS failed_checks,
                round(avg(c.response_time_ms))::int AS avg_response_time_ms,
                min(c.response_time_ms)::int AS min_response_time_ms,
                max(c.response_time_ms)::int AS max_response_time_ms,
                m.check_interval_seconds
            ")
            ->get();

        if ($rows->isEmpty()) {
            return 0;
        }

        $now = CarbonImmutable::now();

        $payload = $rows->map(fn ($row) => [
            'monitor_id' => (int) $row->monitor_id,
            'hour_start' => $row->hour_start,
            'total_checks' => (int) $row->total_checks,
            'successful_checks' => (int) $row->successful_checks,
            'avg_response_time_ms' => $row->avg_response_time_ms,
            'min_response_time_ms' => $row->min_response_time_ms,
            'max_response_time_ms' => $row->max_response_time_ms,
            'downtime_seconds' => min(
                3600,
                (int) $row->failed_checks * (int) $row->check_interval_seconds
            ),
            'created_at' => $now,
            'updated_at' => $now,
        ])->all();

        MonitorHourlyStat::upsert(
            $payload,
            ['monitor_id', 'hour_start'],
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