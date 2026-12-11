<?php

namespace App\Enums;

enum OrganizationRole: string
{
    case Owner = 'owner';
    case Member = 'member';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Owner',
            self::Member => 'Member',
        };
    }

    public function canManageMonitors(): bool
    {
        return true;
    }

    public function canManageBilling(): bool
    {
        return $this === self::Owner;
    }

    public function canDeleteOrganization(): bool
    {
        return $this === self::Owner;
    }
}