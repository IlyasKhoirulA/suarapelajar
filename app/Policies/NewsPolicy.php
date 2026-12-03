<?php

namespace App\Policies;

use App\Models\News;
use App\Models\OrganizationalUnit;
use App\Models\User;

class NewsPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->hasPermission($user, 'content.view')
            && $this->hasActiveNewsScope($user);
    }

    public function view(User $user, News $news): bool
    {
        return $this->hasPermission($user, 'content.view')
            && $this->canAccessNewsUnit($user, $news);
    }

    public function create(User $user, News|string|null $news = null): bool
    {
        if (! $this->hasPermission($user, 'content.create') || ! $this->hasActiveNewsScope($user)) {
            return false;
        }

        return ! $news instanceof News || $this->canAccessNewsUnit($user, $news);
    }

    public function canCreateForUnit(User $user, OrganizationalUnit $unit): bool
    {
        return $this->create($user, new News(['organizational_unit_id' => $unit->getKey()]));
    }

    public function update(User $user, News $news): bool
    {
        return $this->hasPermission($user, 'content.update')
            && $this->canAccessNewsUnit($user, $news);
    }

    public function delete(User $user, News $news): bool
    {
        return $user->hasRole('super-admin')
            && $user->canViewAllOrganizationalUnits()
            && $this->hasPermission($user, 'content.delete')
            && $this->canAccessNewsUnit($user, $news);
    }

    public function publish(User $user, News $news): bool
    {
        return $this->hasPermission($user, 'content.publish')
            && $this->canAccessNewsUnit($user, $news);
    }

    public function archive(User $user, News $news): bool
    {
        return $this->hasPermission($user, 'content.archive')
            && $this->canAccessNewsUnit($user, $news);
    }

    private function hasPermission(User $user, string $permission): bool
    {
        return $user->is_active && $user->hasPermissionTo($permission);
    }

    private function hasActiveNewsScope(User $user): bool
    {
        return $user->canViewAllOrganizationalUnits() || $user->canViewOwnPcUnit();
    }

    private function canAccessNewsUnit(User $user, News $news): bool
    {
        $unit = $news->relationLoaded('organizationalUnit')
            ? $news->organizationalUnit
            : OrganizationalUnit::query()->find($news->organizational_unit_id);

        return $unit !== null && $user->canAccessOrganizationalUnit($unit);
    }
}
