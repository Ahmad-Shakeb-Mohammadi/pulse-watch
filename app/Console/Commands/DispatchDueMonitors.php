<?php

namespace App\Console\Commands;

use App\Jobs\CheckMonitorJob;
use App\Models\Monitor;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class DispatchDueMonitors extends Command
{
    protected $signature = 'monitors:dispatch-due {--limit=500}';

    protected $description = 'Queue a check for every monitor whose next check is due.';

    public function handle(): int
    {
        $due = Monitor::query()
            ->due()
            ->orderBy('next_check_at')
            ->limit((int) $this->option('limit'))
            ->get();

        foreach ($due as $monitor) {
            $monitor->next_check_at = CarbonImmutable::now()
                ->addSeconds($monitor->check_interval_seconds);

            $monitor->save();

            CheckMonitorJob::dispatch($monitor->getKey());
        }

        $this->info("Dispatched {$due->count()} check(s).");

        return self::SUCCESS;
    }
}