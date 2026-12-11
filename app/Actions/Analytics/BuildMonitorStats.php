<?php

namespace App\Actions\Analytics;

use App\Enums\StatsPeriod;
use App\Models\Monitor;
use Carbon\CarbonImmutable;

class BuildMonitorStats
{
    /**
     * @return array{summary: array<string, mixed>, series: array<int, array<string, mixed>>}
     */
    public function handle(Monitor $monitor, StatsPeriod $period): array
    {
        $from = $period->startAt();
        $to = CarbonImmutable::now();

        $rows = $period->isHourly()
            ? $monitor->hourlyStats()
            ->where('hour_start', '>=', $from->startOfHour())
            ->where('hour_start', '<=', $to)
            ->orderBy('hour_start')
            ->get()
            : $monitor->dailyStats()
            ->where('day', '>=', $from->startOfDay())
            ->orderBy('day')
            ->get();

        $totalChecks = (int) $rows->sum('total_checks');
        $successfulChecks = (int) $rows->sum('successful_checks');
        $downtimeSeconds = (int) $rows->sum('downtime_seconds');

        $weightedResponseSum = $rows->sum(
            fn($row) => ((int) ($row->avg_response_time_ms ?? 0)) * (int) $row->total_checks
        );

        $series = $rows->map(fn($row) => [
            'bucket' => ($row->hour_start ?? $row->day)->toIso8601String(),
            'total_checks' => (int) $row->total_checks,
            'successful_checks' => (int) $row->successful_checks,
            'uptime_percent' => $row->uptimePercent(),
            'avg_response_time_ms' => $row->avg_response_time_ms,
            'min_response_time_ms' => $row->min_response_time_ms,
            'max_response_time_ms' => $row->max_response_time_ms,
            'downtime_seconds' => (int) $row->downtime_seconds,
        ])->values()->all();

        return [
            'summary' => [
                'total_checks' => $totalChecks,
                'successful_checks' => $successfulChecks,
                'failed_checks' => $totalChecks - $successfulChecks,
                'uptime_percent' => $totalChecks > 0
                    ? round($successfulChecks / $totalChecks * 100, 2)
                    : null,
                'downtime_seconds' => $downtimeSeconds,
                'avg_response_time_ms' => $totalChecks > 0
                    ? (int) round($weightedResponseSum / $totalChecks)
                    : null,
                'min_response_time_ms' => $rows->min('min_response_time_ms'),
                'max_response_time_ms' => $rows->max('max_response_time_ms'),
                'bucket_count' => count($series),
            ],
            'series' => $series,
        ];
    }
}
