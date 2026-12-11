<?php

namespace App\Enums;

enum SiteType: string
{
    case Website = 'website';
    case Api = 'api';

    public function label(): string
    {
        return match ($this) {
            self::Website => 'Website',
            self::Api => 'API',
        };
    }
}