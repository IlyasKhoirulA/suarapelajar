<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrganizationalUnit extends Model
{
    use HasFactory;

    protected $fillable = [
        'parent_id',
        'type',
        'name',
        'slug',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function organizationPeriods(): HasMany
    {
        return $this->hasMany(OrganizationPeriod::class);
    }

    public function activeOrganizationPeriod(): HasMany
    {
        return $this->organizationPeriods()
            ->where('is_active', true);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->canViewAllOrganizationalUnits()) {
            return $query;
        }

        if ($user->canViewOwnOrganizationalUnit()) {
            return $query
                ->whereKey($user->organizational_unit_id)
                ->where('is_active', true);
        }

        return $query->whereKey([]);
    }
}
