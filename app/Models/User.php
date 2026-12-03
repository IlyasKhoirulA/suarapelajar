<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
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
    private const PHASE_ONE_ROLE_SLUGS = ['super-admin', 'admin-pc'];

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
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
        $roleSlugs = match ($slug) {
            'units.view-global' => ['super-admin'],
            'units.view-own' => ['admin-pc'],
            default => self::PHASE_ONE_ROLE_SLUGS,
        };

        if ($this->relationLoaded('roles')) {
            return $this->roles
                ->whereIn('slug', $roleSlugs)
                ->contains(fn (Role $role) => $role->permissions->contains('slug', $slug));
        }

        return $this->roles()
            ->whereIn('slug', $roleSlugs)
            ->whereHas('permissions', fn ($query) => $query->where('slug', $slug))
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
        if (! $this->is_active
            || ! $this->hasRole('admin-pc')
            || $this->organizational_unit_id === null
            || ! $this->hasPermissionTo('units.view-own')) {
            return false;
        }

        if ($this->relationLoaded('organizationalUnit')) {
            return $this->organizationalUnit?->type === 'pc'
                && $this->organizationalUnit->is_active;
        }

        return $this->organizationalUnit()
            ->where('type', 'pc')
            ->where('is_active', true)
            ->exists();
    }

    public function canAccessOrganizationalUnit(OrganizationalUnit $unit): bool
    {
        if ($this->canViewAllOrganizationalUnits()) {
            return true;
        }

        return $this->canViewOwnPcUnit()
            && $unit->type === 'pc'
            && $unit->is_active
            && (int) $this->organizational_unit_id === (int) $unit->getKey();
    }
}
