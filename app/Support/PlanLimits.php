<?php

namespace App\Support;

use App\Models\Organization;
use Illuminate\Validation\ValidationException;

class PlanLimits
{
    public function maxMonitors(Organization $organization): ?int
    {
        return config("pulsewatch.plans.{$organization->plan}.max_monitors");
    }

    public function minIntervalSeconds(Organization $organization): int
    {
        return (int) config(
            "pulsewatch.plans.{$organization->plan}.min_interval_seconds",
            60
        );
    }

    public function assertIntervalAllowed(Organization $organization, ?int $seconds): void
    {
        if ($seconds === null) {
            return;
        }

        $min = $this->minIntervalSeconds($organization);

        if ($seconds < $min) {
            throw ValidationException::withMessages([
                'check_interval_seconds' => "Your {$organization->plan} plan requires at least {$min} seconds between checks.",
            ]);
        }
    }

    public function assertMonitorQuota(Organization $organization): void
    {
        $limit = $this->maxMonitors($organization);

        if ($limit === null) {
            return;
        }

        if ($organization->monitors()->count() >= $limit) {
            throw ValidationException::withMessages([
                'monitor' => "Your {$organization->plan} plan allows up to {$limit} monitors.",
            ]);
        }
    }
}