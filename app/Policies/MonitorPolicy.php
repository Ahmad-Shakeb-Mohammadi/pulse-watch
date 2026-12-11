<?php

namespace App\Policies;

use App\Models\Monitor;
use App\Models\Organization;
use App\Models\User;

class MonitorPolicy
{
    public function viewAny(User $user, Organization $organization): bool
    {
        return $organization->hasMember($user);
    }

    public function view(User $user, Monitor $monitor): bool
    {
        return $monitor->organization->hasMember($user);
    }

    public function create(User $user, Organization $organization): bool
    {
        return $organization->roleOf($user)?->canManageMonitors() ?? false;
    }

    public function update(User $user, Monitor $monitor): bool
    {
        return $monitor->organization->roleOf($user)?->canManageMonitors() ?? false;
    }

    public function delete(User $user, Monitor $monitor): bool
    {
        return $monitor->organization->roleOf($user)?->canManageMonitors() ?? false;
    }
}