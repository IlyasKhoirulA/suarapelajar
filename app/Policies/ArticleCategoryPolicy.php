<?php

namespace App\Policies;

use App\Models\ArticleCategory;
use App\Models\User;

class ArticleCategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->hasScope($user) && $this->hasPermission($user, 'content.view');
    }

    public function create(User $user): bool
    {
        return $this->hasScope($user) && $this->hasPermission($user, 'content.create');
    }

    public function update(User $user, ArticleCategory $category): bool
    {
        return $this->hasPermission($user, 'content.update')
            && $this->canManageUnit($user, $category->organizational_unit_id);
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
