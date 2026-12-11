<?php

namespace App\Console\Commands;

use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PurgeMonitorData extends Command
{
    protected $signature = 'monitors:purge {--chunk=5000}';

    protected $description = 'Delete monitoring data past its retention window.';

    public function handle(): int
    {
        $chunk = (int) $this->option('chunk');

        $rawCutoff = CarbonImmutable::now()
            ->subDays((int) config('pulsewatch.retention.raw_checks_days'));

        $hourlyCutoff = CarbonImmutable::now()
            ->subDays((int) config('pulsewatch.retention.hourly_stats_days'));

        $raw = $this->purge('monitor_checks', 'checked_at', $rawCutoff, $chunk);
        $hourly = $this->purge('monitor_hourly_stats', 'hour_start', $hourlyCutoff, $chunk);

        $this->info("Purged {$raw} raw check(s) and {$hourly} hourly row(s).");

        return self::SUCCESS;
    }

    private function purge(string $table, string $column, CarbonImmutable $cutoff, int $chunk): int
    {
        $total = 0;

        do {
            $deleted = DB::table($table)
                ->whereIn('id', function ($query) use ($table, $column, $cutoff, $chunk) {
                    $query->from($table)
                        ->select('id')
                        ->where($column, '<', $cutoff)
                        ->limit($chunk);
                })
                ->delete();

            $total += $deleted;
        } while ($deleted > 0);

        return $total;
    }
}