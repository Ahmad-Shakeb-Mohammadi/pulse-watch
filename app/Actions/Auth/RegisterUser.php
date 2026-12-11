<?php

namespace App\Actions\Auth;

use App\Enums\OrganizationRole;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RegisterUser
{
    /**
     * @return array{0: User, 1: Organization}
     */
    public function handle(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
            ]);

            $organization = Organization::create([
                'name' => $data['organization_name'],
                'owner_id' => $user->getKey(),
            ]);

            $organization->members()->attach($user->getKey(), [
                'role' => OrganizationRole::Owner->value,
                'joined_at' => now(),
            ]);

            return [$user, $organization];
        });
    }
}