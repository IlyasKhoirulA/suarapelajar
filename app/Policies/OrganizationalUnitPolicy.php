<?php

namespace App\Policies;

use App\Models\OrganizationalUnit;
use App\Models\User;

class OrganizationalUnitPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canViewAllOrganizationalUnits() || $user->canViewOwnPcUnit();
    }

    public function view(User $user, OrganizationalUnit $organizationalUnit): bool
    {
        return $user->canAccessOrganizationalUnit($organizationalUnit);
    }
}
