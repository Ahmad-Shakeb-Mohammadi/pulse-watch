<?php

namespace App\Actions\Monitoring;

use App\Enums\MonitorStatus;
use App\Models\Monitor;
use App\Models\MonitorCheck;
use App\Models\MonitorIncident;
use App\Notifications\MonitorDownNotification;
use App\Notifications\MonitorRecoveredNotification;
use App\Support\CheckResult;
use App\Support\HttpChecker;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

class CheckMonitor
{
    public function __construct(private readonly HttpChecker $checker) {}

    public function handle(Monitor $monitor, ?CarbonImmutable $checkedAt = null): MonitorCheck
    {
        $checkedAt ??= CarbonImmutable::now();

        $result = $this->checker->check($monitor);

        $openedIncident = null;
        $resolvedIncident = null;

        $check = DB::transaction(function () use ($monitor, $result, $checkedAt, &$openedIncident, &$resolvedIncident) {
            $check = $monitor->checks()->create([
                'status' => $result->isUp ? MonitorStatus::Up : MonitorStatus::Down,
                'status_code' => $result->statusCode,
                'response_time_ms' => $result->responseTimeMs,
                'error' => $result->error,
                'checked_at' => $checkedAt,
            ]);

            $this->updateMonitorState($monitor, $result, $checkedAt);

            [$openedIncident, $resolvedIncident] = $this->syncIncident($monitor, $result, $checkedAt);

            return $check;
        });

        $this->sendAlerts($monitor, $openedIncident, $resolvedIncident);

        return $check;
    }

    private function updateMonitorState(Monitor $monitor, CheckResult $result, CarbonImmutable $checkedAt): void
    {
        $monitor->last_checked_at = $checkedAt;
        $monitor->last_response_time_ms = $result->responseTimeMs;

        if ($result->isUp) {
            $monitor->consecutive_successes = $monitor->consecutive_successes + 1;
            $monitor->consecutive_failures = 0;
            $monitor->current_status = MonitorStatus::Up;
        } else {
            $monitor->consecutive_failures = $monitor->consecutive_failures + 1;
            $monitor->consecutive_successes = 0;

            $threshold = (int) config('pulsewatch.monitoring.failure_threshold', 2);

            if ($monitor->consecutive_failures >= $threshold) {
                $monitor->current_status = MonitorStatus::Down;
            }
        }

        $monitor->next_check_at = $monitor->is_active
            ? $checkedAt->addSeconds($monitor->check_interval_seconds)
            : null;

        $monitor->save();
    }

    /**
     * @return array{0: ?MonitorIncident, 1: ?MonitorIncident} [opened, resolved]
     */
    private function syncIncident(Monitor $monitor, CheckResult $result, CarbonImmutable $checkedAt): array
    {
        $open = $monitor->openIncident()->first();

        if ($result->isUp) {
            if ($open === null) {
                return [null, null];
            }

            $open->update(['resolved_at' => $checkedAt]);

            return [null, $open];
        }

        if ($open !== null) {
            $open->increment('failed_checks');

            return [null, null];
        }

        if ($monitor->current_status !== MonitorStatus::Down) {
            return [null, null];
        }

        try {
            $incident = MonitorIncident::create([
                'monitor_id' => $monitor->getKey(),
                'organization_id' => $monitor->organization_id,
                'started_at' => $checkedAt,
                'cause' => $result->error,
                'failed_checks' => 1,
            ]);

            return [$incident, null];
        } catch (QueryException $e) {
            Log::warning('Incident insert failed', [
                'monitor_id' => $monitor->getKey(),
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    private function sendAlerts(
        Monitor $monitor,
        ?MonitorIncident $openedIncident,
        ?MonitorIncident $resolvedIncident
    ): void {
        if ($openedIncident === null && $resolvedIncident === null) {
            return;
        }

        try {
            $monitor->loadMissing('organization');

            $recipients = $monitor->organization->members()->get();

            if ($recipients->isEmpty()) {
                return;
            }

            if ($openedIncident !== null) {
                Notification::send($recipients, new MonitorDownNotification($monitor, $openedIncident));
            }

            if ($resolvedIncident !== null) {
                Notification::send($recipients, new MonitorRecoveredNotification($monitor, $resolvedIncident));
            }
        } catch (Throwable $e) {
            Log::warning('Failed to dispatch monitor alerts', [
                'monitor_id' => $monitor->getKey(),
                'error' => $e->getMessage(),
            ]);
        }
    }
}
