<?php

namespace App\Actions\Organizations;

use App\Enums\Role;
use App\Models\Organization;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;

class CreateOrganization
{
    public function handle(User $owner, string $name, bool $personal = false): Organization
    {
        return DB::transaction(function () use ($owner, $name, $personal) {
            $organization = Organization::create([
                'name' => $name,
                'owner_id' => $owner->id,
                'personal' => $personal,
            ]);

            $organization->addMember($owner, Role::Owner);
            $owner->switchOrganization($organization);

            Audit::log('organization.created', $organization, ['name' => $name], $organization, $owner);

            return $organization;
        });
    }
}
