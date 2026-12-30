<?php

namespace App\Policies;

use App\Models\Event;
use App\Models\OrganizationalUnit;
use App\Models\User;

class EventPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->hasPermission($user, 'content.view')
            && $this->hasActiveEventScope($user);
    }

    public function view(User $user, Event $event): bool
    {
        return $this->hasPermission($user, 'content.view')
            && $this->canAccessEventUnit($user, $event);
    }

    public function create(User $user): bool
    {
        return $this->hasPermission($user, 'content.create')
            && $this->hasActiveEventScope($user);
    }

    public function update(User $user, Event $event): bool
    {
        return $this->hasPermission($user, 'content.update')
            && $this->canAccessEventUnit($user, $event);
    }

    public function delete(User $user, Event $event): bool
    {
        return $user->hasRole('super-admin')
            && $user->canViewAllOrganizationalUnits()
            && $this->hasPermission($user, 'content.delete')
            && $this->canAccessEventUnit($user, $event);
    }

    public function publish(User $user, Event $event): bool
    {
        return $this->hasPermission($user, 'content.publish')
            && $this->canAccessEventUnit($user, $event);
    }

    public function archive(User $user, Event $event): bool
    {
        return $this->hasPermission($user, 'content.archive')
            && $this->canAccessEventUnit($user, $event);
    }

    private function hasPermission(User $user, string $permission): bool
    {
        return $user->is_active
            && $user->hasPermissionTo($permission);
    }

    private function hasActiveEventScope(User $user): bool
    {
        return $user->canViewAllOrganizationalUnits()
            || $user->canViewOwnPcUnit();
    }

    private function canAccessEventUnit(User $user, Event $event): bool
    {
        $unit = $event->relationLoaded('organizationalUnit')
            ? $event->organizationalUnit
            : OrganizationalUnit::query()->find($event->organizational_unit_id);

        return $unit !== null
            && $user->canAccessOrganizationalUnit($unit);
    }
}
