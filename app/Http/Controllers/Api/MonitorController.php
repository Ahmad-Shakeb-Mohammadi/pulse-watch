<?php

namespace App\Http\Controllers\Api;

use App\Actions\Monitoring\CreateMonitor;
use App\Enums\MonitorStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Monitor\StoreMonitorRequest;
use App\Http\Requests\Monitor\UpdateMonitorRequest;
use App\Http\Resources\MonitorResource;
use App\Models\Monitor;
use App\Models\Organization;
use App\Support\PlanLimits;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class MonitorController extends Controller
{
    public function index(Request $request, Organization $organization): AnonymousResourceCollection
    {
        $this->authorize('viewAny', [Monitor::class, $organization]);

        $monitors = $organization->monitors()
            ->with(['site', 'openIncident'])
            ->latest()
            ->paginate(20);

        return MonitorResource::collection($monitors);
    }

    public function store(
        StoreMonitorRequest $request,
        Organization $organization,
        CreateMonitor $createMonitor
    ): JsonResponse {
        $this->authorize('create', [Monitor::class, $organization]);

        $monitor = $createMonitor->handle($organization, $request->validated());

        $monitor->load('site');

        return response()->json([
            'data' => new MonitorResource($monitor),
        ], 201);
    }

    public function show(Organization $organization, string $monitor): JsonResponse
    {
        $monitor = $organization->monitors()
            ->with(['site', 'openIncident'])
            ->findOrFail($monitor);

        $this->authorize('view', $monitor);

        $checks = $monitor->checks()
            ->latest('checked_at')
            ->limit(10)
            ->get(['status', 'status_code', 'response_time_ms', 'error', 'checked_at'])
            ->map(fn ($check) => [
                'status' => $check->status->value,
                'status_code' => $check->status_code,
                'response_time_ms' => $check->response_time_ms,
                'error' => $check->error,
                'checked_at' => $check->checked_at->toIso8601String(),
            ]);

        return response()->json([
            'data' => [
                ...(new MonitorResource($monitor))->resolve(),
                'recent_checks' => $checks,
            ],
        ]);
    }

    public function update(
        UpdateMonitorRequest $request,
        Organization $organization,
        PlanLimits $planLimits,
        string $monitor
    ): JsonResponse {
        $monitor = $organization->monitors()->findOrFail($monitor);

        $this->authorize('update', $monitor);

        $data = $request->validated();

        $planLimits->assertIntervalAllowed(
            $organization,
            $data['check_interval_seconds'] ?? null
        );

        $urlChanged = isset($data['url']) && $data['url'] !== $monitor->url;

        DB::transaction(function () use ($monitor, $data, $urlChanged) {
            $monitor->fill($data);

            if ($urlChanged) {
                $monitor->current_status = MonitorStatus::Pending;
                $monitor->consecutive_failures = 0;
                $monitor->consecutive_successes = 0;
            }

            if (array_key_exists('is_active', $data)) {
                $monitor->next_check_at = $data['is_active']
                    ? ($monitor->next_check_at ?? now())
                    : null;
            }

            if ($urlChanged && $monitor->is_active) {
                $monitor->next_check_at = now();
            }

            $monitor->save();

            if ($urlChanged) {
                $monitor->openIncident()->update(['resolved_at' => now()]);
            }
        });

        $monitor->load('site');

        return response()->json(['data' => new MonitorResource($monitor)]);
    }

    public function destroy(Organization $organization, string $monitor): JsonResponse
    {
        $monitor = $organization->monitors()->findOrFail($monitor);

        $this->authorize('delete', $monitor);

        $monitor->delete();

        return response()->json(['data' => ['message' => 'Monitor deleted.']]);
    }
}