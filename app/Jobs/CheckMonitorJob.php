<?php

namespace App\Jobs;

use App\Actions\Monitoring\CheckMonitor;
use App\Models\Monitor;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;

class CheckMonitorJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 60;

    public function __construct(public readonly int $monitorId)
    {
    }

    public function middleware(): array
    {
        return [
            (new WithoutOverlapping('monitor:'.$this->monitorId))
                ->expireAfter(120)
                ->dontRelease(),
        ];
    }

    public function handle(CheckMonitor $checkMonitor): void
    {
        $monitor = Monitor::find($this->monitorId);

        if ($monitor === null || ! $monitor->is_active) {
            return;
        }

        $checkMonitor->handle($monitor);
    }
}