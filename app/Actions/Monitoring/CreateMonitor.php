<?php

namespace App\Actions\Monitoring;

use App\Enums\MonitorStatus;
use App\Models\Monitor;
use App\Models\Organization;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Support\PlanLimits;

class CreateMonitor
{
    public function __construct(private readonly PlanLimits $planLimits) {}
    public function handle(Organization $organization, array $data): Monitor
    {
        return DB::transaction(function () use ($organization, $data) {
            $this->planLimits->assertMonitorQuota($organization);
            $this->planLimits->assertIntervalAllowed(
                $organization,
                $data['check_interval_seconds'] ?? null
            );

            $site = $organization->sites()->findOrFail($data['site_id']);

            $isActive = $data['is_active'] ?? true;

            $monitor = new Monitor([
                'name' => $data['name'],
                'url' => $data['url'],
                'method' => $data['method'] ?? 'GET',
                'check_interval_seconds' => $data['check_interval_seconds']
                    ?? config('pulsewatch.monitoring.default_interval_seconds'),
                'timeout_seconds' => $data['timeout_seconds']
                    ?? config('pulsewatch.monitoring.default_timeout_seconds'),
                'expected_status_code' => $data['expected_status_code'] ?? 200,
                'is_active' => $isActive,
            ]);

            $monitor->organization_id = $organization->getKey();
            $monitor->site_id = $site->getKey();
            $monitor->current_status = MonitorStatus::Pending;
            $monitor->consecutive_failures = 0;
            $monitor->consecutive_successes = 0;
            $monitor->next_check_at = $isActive ? now() : null;

            $monitor->save();

            return $monitor;
        });
    }
}
