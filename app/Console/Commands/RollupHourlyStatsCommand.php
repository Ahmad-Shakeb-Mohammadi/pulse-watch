<?php

namespace App\Console\Commands;

use App\Actions\Monitoring\RollupHourlyStats;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class RollupHourlyStatsCommand extends Command
{
    protected $signature = 'monitors:rollup-hourly {--hours=3}';

    protected $description = 'Aggregate raw checks into hourly buckets.';

    public function handle(RollupHourlyStats $rollup): int
    {
        $to = CarbonImmutable::now()->startOfHour()->addHour();
        $from = $to->subHours((int) $this->option('hours'));

        $count = $rollup->handle($from, $to);

        $this->info("Hourly rollup: {$count} bucket(s) written ({$from} → {$to}).");

        return self::SUCCESS;
    }
}