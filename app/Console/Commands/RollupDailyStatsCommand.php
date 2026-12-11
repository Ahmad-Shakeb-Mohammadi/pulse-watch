<?php

namespace App\Console\Commands;

use App\Actions\Monitoring\RollupDailyStats;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class RollupDailyStatsCommand extends Command
{
    protected $signature = 'monitors:rollup-daily {--days=2}';

    protected $description = 'Aggregate hourly buckets into daily buckets.';

    public function handle(RollupDailyStats $rollup): int
    {
        $to = CarbonImmutable::now()->startOfDay()->addDay();
        $from = $to->subDays((int) $this->option('days'));

        $count = $rollup->handle($from, $to);

        $this->info("Daily rollup: {$count} bucket(s) written ({$from} → {$to}).");

        return self::SUCCESS;
    }
}
