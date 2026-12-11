<?php

namespace App\Policies;

use App\Models\Organization;
use App\Models\Site;
use App\Models\User;

class SitePolicy
{
    public function viewAny(User $user, Organization $organization): bool
    {
        return $organization->hasMember($user);
    }

    public function view(User $user, Site $site): bool
    {
        return $site->organization->hasMember($user);
    }

    public function create(User $user, Organization $organization): bool
    {
        return $organization->roleOf($user)?->canManageMonitors() ?? false;
    }

    public function update(User $user, Site $site): bool
    {
        return $site->organization->roleOf($user)?->canManageMonitors() ?? false;
    }

    public function delete(User $user, Site $site): bool
    {
        return $site->organization->roleOf($user)?->canDeleteOrganization() ?? false;
    }
}