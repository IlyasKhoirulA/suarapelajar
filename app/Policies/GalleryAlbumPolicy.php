<?php

namespace App\Policies;

use App\Models\GalleryAlbum;
use App\Models\OrganizationalUnit;
use App\Models\User;

class GalleryAlbumPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->hasPermission($user, 'content.view')
            && $this->hasActiveScope($user);
    }

    public function view(User $user, GalleryAlbum $album): bool
    {
        return $this->hasPermission($user, 'content.view')
            && $this->canAccessUnit($user, $album);
    }

    public function create(User $user): bool
    {
        return $this->hasPermission($user, 'content.create')
            && $this->hasActiveScope($user);
    }

    public function update(User $user, GalleryAlbum $album): bool
    {
        return $this->hasPermission($user, 'content.update')
            && $this->canAccessUnit($user, $album);
    }

    public function delete(User $user, GalleryAlbum $album): bool
    {
        return $user->hasRole('super-admin')
            && $user->canViewAllOrganizationalUnits()
            && $this->hasPermission($user, 'content.delete')
            && $this->canAccessUnit($user, $album);
    }

    public function publish(User $user, GalleryAlbum $album): bool
    {
        return $this->hasPermission($user, 'content.publish')
            && $this->canAccessUnit($user, $album);
    }

    public function archive(User $user, GalleryAlbum $album): bool
    {
        return $this->hasPermission($user, 'content.archive')
            && $this->canAccessUnit($user, $album);
    }

    private function hasPermission(User $user, string $permission): bool
    {
        return $user->is_active
            && $user->hasPermissionTo($permission);
    }

    private function hasActiveScope(User $user): bool
    {
        return $user->canViewAllOrganizationalUnits()
            || $user->canViewOwnPcUnit();
    }

    private function canAccessUnit(User $user, GalleryAlbum $album): bool
    {
        $unit = $album->relationLoaded('organizationalUnit')
            ? $album->organizationalUnit
            : OrganizationalUnit::query()->find(
                $album->organizational_unit_id
            );

        return $unit !== null
            && $user->canAccessOrganizationalUnit($unit);
    }
}
