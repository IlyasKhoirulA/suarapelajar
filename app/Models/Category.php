<?php

namespace App\Models;

use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use HasFactory;

    protected $fillable = ['organizational_unit_id', 'name', 'slug', 'description', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function organizationalUnit(): BelongsTo
    {
        return $this->belongsTo(OrganizationalUnit::class);
    }

    public function news(): HasMany
    {
        return $this->hasMany(News::class);
    }

    public function scopeGlobal(Builder $query): Builder
    {
        return $query->whereNull('organizational_unit_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** Categories available to a unit: shared categories plus categories owned by it. */
    public function scopeForUnit(Builder $query, OrganizationalUnit|int $unit): Builder
    {
        $unitId = $unit instanceof OrganizationalUnit ? $unit->getKey() : $unit;

        return $query->where(function (Builder $query) use ($unitId) {
            $query->whereNull('organizational_unit_id')
                ->orWhere('organizational_unit_id', $unitId);
        });
    }

    public function isUsableForUnit(OrganizationalUnit|int $unit): bool
    {
        $unitId = $unit instanceof OrganizationalUnit ? $unit->getKey() : $unit;

        return $this->organizational_unit_id === null
            || (int) $this->organizational_unit_id === (int) $unitId;
    }

    protected static function booted(): void
    {
        static::deleting(function (Category $category): void {
            if ($category->news()->withTrashed()->exists()) {
                throw new DomainException('Kategori yang masih digunakan berita tidak dapat dihapus.');
            }
        });
    }
}
