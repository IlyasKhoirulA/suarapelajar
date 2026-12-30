<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'organizational_unit_id', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function organizationalUnit(): BelongsTo
    {
        return $this->belongsTo(OrganizationalUnit::class);
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class)->withTimestamps();
    }

    public function hasRole(string $slug): bool
    {
        if ($this->relationLoaded('roles')) {
            return $this->roles->contains('slug', $slug);
        }

        return $this->roles()->where('slug', $slug)->exists();
    }

    public function hasPermissionTo(string $slug): bool
    {
        if ($this->relationLoaded('roles')) {
            $this->loadMissing('roles.permissions');

            return $this->roles->contains(
                fn (Role $role) => $role->permissions->contains('slug', $slug)
            );
        }

        return $this->roles()
            ->whereHas(
                'permissions',
                fn ($query) => $query->where('slug', $slug)
            )
            ->exists();
    }

    public function canViewAllOrganizationalUnits(): bool
    {
        return $this->is_active
            && $this->hasRole('super-admin')
            && $this->hasPermissionTo('units.view-global');
    }

    public function canViewOwnPcUnit(): bool
    {
        return $this->is_active
            && $this->hasRole('admin-pc')
            && $this->organizational_unit_id !== null
            && $this->hasPermissionTo('units.view-own')
            && $this->organizationalUnit()
                ->where('type', 'pc')
                ->where('is_active', true)
                ->exists();
    }

    public function canViewOwnOrganizationalUnit(): bool
    {
        if (! $this->is_active
            || $this->organizational_unit_id === null
            || ! $this->hasPermissionTo('units.view-own')) {
            return false;
        }

        $allowedTypes = [];

        if ($this->hasRole('admin-pc')) {
            $allowedTypes[] = 'pc';
        }

        if ($this->hasRole('admin-pac')) {
            $allowedTypes[] = 'pac';
        }

        if ($this->hasRole('admin-pk')) {
            $allowedTypes[] = 'pk';
        }

        return $allowedTypes !== []
            && $this->organizationalUnit()
                ->whereIn('type', $allowedTypes)
                ->where('is_active', true)
                ->exists();
    }

    public function canAccessOrganizationalUnit(OrganizationalUnit $unit): bool
    {
        if (! $this->is_active || ! $unit->is_active) {
            return false;
        }

        if ($this->canViewAllOrganizationalUnits()) {
            return true;
        }

        return $this->canViewOwnOrganizationalUnit()
            && (int) $this->organizational_unit_id === (int) $unit->getKey()
            && (
                ($unit->type === 'pc' && $this->hasRole('admin-pc'))
                || ($unit->type === 'pac' && $this->hasRole('admin-pac'))
                || ($unit->type === 'pk' && $this->hasRole('admin-pk'))
            );
    }
}
