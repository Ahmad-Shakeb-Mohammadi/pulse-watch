<?php

namespace App\Http\Controllers\Api;

use App\Actions\Analytics\BuildMonitorStats;
use App\Enums\StatsPeriod;
use App\Http\Controllers\Controller;
use App\Models\Monitor;
use App\Models\MonitorHourlyStat;
use App\Models\Organization;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class MonitorStatsController extends Controller
{
    public function show(
        Request $request,
        Organization $organization,
        string $monitor,
        BuildMonitorStats $builder
    ): JsonResponse {
        $monitor = $organization->monitors()
            ->with('openIncident')
            ->findOrFail($monitor);

        $this->authorize('view', $monitor);

        $period = StatsPeriod::tryFrom((string) $request->query('period', ''))
            ?? StatsPeriod::default();

        $aggregates = Cache::remember(
            "monitor:{$monitor->id}:stats:{$period->value}",
            now()->addSeconds(60),
            fn() => $builder->handle($monitor, $period)
        );

        return response()->json([
            'data' => [
                'monitor' => [
                    'id' => $monitor->id,
                    'name' => $monitor->name,
                    'url' => $monitor->url,
                    'status' => $monitor->current_status->value,
                    'status_label' => $monitor->current_status->label(),
                    'status_color' => $monitor->current_status->color(),
                    'is_active' => $monitor->is_active,
                    'last_checked_at' => $monitor->last_checked_at?->toIso8601String(),
                    'last_response_time_ms' => $monitor->last_response_time_ms,
                ],
                'period' => $period->value,
                'period_label' => $period->label(),
                'granularity' => $period->isHourly() ? 'hour' : 'day',
                'from' => $period->startAt()->toIso8601String(),
                'to' => CarbonImmutable::now()->toIso8601String(),
                'open_incident' => $monitor->openIncident ? [
                    'id' => $monitor->openIncident->id,
                    'started_at' => $monitor->openIncident->started_at->toIso8601String(),
                    'cause' => $monitor->openIncident->cause,
                ] : null,
                'summary' => $aggregates['summary'],
                'series' => $aggregates['series'],
            ],
        ]);
    }

    public function overview(Organization $organization): JsonResponse
    {
        $this->authorize('viewAny', [Monitor::class, $organization]);

        $monitors = $organization->monitors()
            ->with('openIncident')
            ->orderBy('name')
            ->get();

        $since = CarbonImmutable::now()->subDay();

        $statsByMonitor = MonitorHourlyStat::query()
            ->whereIn('monitor_id', $monitors->pluck('id'))
            ->where('hour_start', '>=', $since->startOfHour())
            ->get()
            ->groupBy('monitor_id');

        $rows = $monitors->map(function (Monitor $monitor) use ($statsByMonitor) {
            $stats = $statsByMonitor->get($monitor->id, collect());

            $total = (int) $stats->sum('total_checks');
            $successful = (int) $stats->sum('successful_checks');

            $weighted = $stats->sum(
                fn($row) => ((int) ($row->avg_response_time_ms ?? 0)) * (int) $row->total_checks
            );

            return [
                'id' => $monitor->id,
                'name' => $monitor->name,
                'url' => $monitor->url,
                'status' => $monitor->current_status->value,
                'status_label' => $monitor->current_status->label(),
                'status_color' => $monitor->current_status->color(),
                'is_active' => $monitor->is_active,
                'uptime_24h' => $total > 0 ? round($successful / $total * 100, 2) : null,
                'avg_response_time_24h' => $total > 0 ? (int) round($weighted / $total) : null,
                'last_response_time_ms' => $monitor->last_response_time_ms,
                'last_checked_at' => $monitor->last_checked_at?->toIso8601String(),
                'has_open_incident' => $monitor->openIncident !== null,
            ];
        })->values();

        return response()->json([
            'data' => $rows,
            'meta' => [
                'total' => $rows->count(),
                'up' => $rows->where('status', 'up')->count(),
                'down' => $rows->where('status', 'down')->count(),
                'pending' => $rows->where('status', 'pending')->count(),
                'with_incidents' => $rows->where('has_open_incident', true)->count(),
            ],
        ]);
    }
}
