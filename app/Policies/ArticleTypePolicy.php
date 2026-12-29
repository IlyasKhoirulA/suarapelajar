<?php

namespace App\Policies;

use App\Models\ArticleType;
use App\Models\User;

class ArticleTypePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->hasScope($user) && $this->hasPermission($user, 'content.view');
    }

    public function create(User $user): bool
    {
        return $this->hasScope($user) && $this->hasPermission($user, 'content.create');
    }

    public function update(User $user, ArticleType $type): bool
    {
        return $this->hasPermission($user, 'content.update')
            && $this->canManageUnit($user, $type->organizational_unit_id);
    }

    private function hasPermission(User $user, string $permission): bool
    {
        return $user->is_active && $user->hasPermissionTo($permission);
    }

    private function hasScope(User $user): bool
    {
        return $user->canViewAllOrganizationalUnits() || $user->canViewOwnPcUnit();
    }

    private function canManageUnit(User $user, ?int $unitId): bool
    {
        if ($user->hasRole('super-admin')) {
            return $user->canViewAllOrganizationalUnits();
        }

        return $unitId !== null
            && $user->canViewOwnPcUnit()
            && (int) $user->organizational_unit_id === $unitId;
    }
}
