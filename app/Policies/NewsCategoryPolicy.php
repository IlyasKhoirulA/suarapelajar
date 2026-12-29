<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\OrganizationalUnit;
use App\Models\User;

class NewsCategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->hasManagementScope($user)
            && $this->hasPermission($user, 'content.view');
    }

    public function view(User $user, Category $category): bool
    {
        return $this->hasPermission($user, 'content.view')
            && $this->canManageCategory($user, $category);
    }

    public function create(User $user, Category|string|null $category = null): bool
    {
        if (! $this->hasManagementScope($user) || ! $this->hasPermission($user, 'content.create')) {
            return false;
        }

        if (! ($category instanceof Category)) {
            return true;
        }

        if ($user->hasRole('super-admin')) {
            return $category->organizational_unit_id === null
                || OrganizationalUnit::query()
                    ->whereKey($category->organizational_unit_id)
                    ->where('is_active', true)
                    ->exists();
        }

        return $category->organizational_unit_id !== null
            && (int) $category->organizational_unit_id === (int) $user->organizational_unit_id;
    }

    public function update(User $user, Category $category): bool
    {
        return $this->hasPermission($user, 'content.update')
            && $this->canManageCategory($user, $category);
    }

    public function toggleActive(User $user, Category $category): bool
    {
        return $this->update($user, $category);
    }

    private function hasPermission(User $user, string $permission): bool
    {
        return $user->is_active && $user->hasPermissionTo($permission);
    }

    private function hasManagementScope(User $user): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->hasRole('super-admin')) {
            return $user->hasPermissionTo('units.view-global');
        }

        return $this->hasOwnActivePcScope($user);
    }

    private function hasOwnActivePcScope(User $user): bool
    {
        return $user->hasRole('admin-pc')
            && $user->organizational_unit_id !== null
            && $user->hasPermissionTo('units.view-own')
            && $user->organizationalUnit()
                ->where('type', 'pc')
                ->where('is_active', true)
                ->exists();
    }

    private function canManageCategory(User $user, Category $category): bool
    {
        if (! $this->hasManagementScope($user)) {
            return false;
        }

        if ($user->hasRole('super-admin')) {
            return true;
        }

        return $category->organizational_unit_id !== null
            && (int) $category->organizational_unit_id === (int) $user->organizational_unit_id;
    }
}
