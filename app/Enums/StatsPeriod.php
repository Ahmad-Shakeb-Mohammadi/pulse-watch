<?php

namespace App\Enums;

use Carbon\CarbonImmutable;

enum StatsPeriod: string
{
    case Last24Hours = '24h';
    case Last7Days = '7d';
    case Last30Days = '30d';
    case Last90Days = '90d';

    public static function default(): self
    {
        return self::Last24Hours;
    }

    public function isHourly(): bool
    {
        return in_array($this, [self::Last24Hours, self::Last7Days], true);
    }

    public function startAt(): CarbonImmutable
    {
        $now = CarbonImmutable::now();

        return match ($this) {
            self::Last24Hours => $now->subDay(),
            self::Last7Days => $now->subDays(7),
            self::Last30Days => $now->subDays(30),
            self::Last90Days => $now->subDays(90),
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Last24Hours => 'Last 24 hours',
            self::Last7Days => 'Last 7 days',
            self::Last30Days => 'Last 30 days',
            self::Last90Days => 'Last 90 days',
        };
    }
}
