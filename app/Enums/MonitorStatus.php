<?php

namespace App\Enums;

enum MonitorStatus: string
{
    case Pending = 'pending';
    case Up = 'up';
    case Down = 'down';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Up => 'Operational',
            self::Down => 'Down',
        };
    }

    public function isUp(): bool
    {
        return $this === self::Up;
    }

    public function isDown(): bool
    {
        return $this === self::Down;
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'gray',
            self::Up => 'green',
            self::Down => 'red',
        };
    }
}