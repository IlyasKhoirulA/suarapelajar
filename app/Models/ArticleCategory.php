<?php

namespace App\Models;

use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ArticleCategory extends Model
{
    use HasFactory;

    protected $fillable = [
        'organizational_unit_id',
        'name',
        'slug',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function organizationalUnit(): BelongsTo
    {
        return $this->belongsTo(OrganizationalUnit::class);
    }

    public function articles(): HasMany
    {
        return $this->hasMany(Article::class, 'article_category_id');
    }

    public function scopeForUnit(Builder $query, OrganizationalUnit|int $unit): Builder
    {
        $unitId = $unit instanceof OrganizationalUnit ? $unit->getKey() : $unit;

        return $query->where(fn (Builder $query) => $query->whereNull('organizational_unit_id')
            ->orWhere('organizational_unit_id', $unitId));
    }

    public function scopeAvailableForUnit(Builder $query, OrganizationalUnit|int $unit): Builder
    {
        return $query->where('is_active', true)->forUnit($unit);
    }

    public function isUsableForUnit(OrganizationalUnit|int $unit): bool
    {
        $unitId = $unit instanceof OrganizationalUnit ? $unit->getKey() : $unit;

        return $this->organizational_unit_id === null
            || (int) $this->organizational_unit_id === (int) $unitId;
    }

    protected static function booted(): void
    {
        static::saving(function (ArticleCategory $category): void {
            if ($category->exists && $category->isDirty('organizational_unit_id')
                && $category->organizational_unit_id !== null
                && $category->articles()->withTrashed()
                    ->where('organizational_unit_id', '!=', $category->organizational_unit_id)
                    ->exists()) {
                throw new DomainException('Kategori artikel tidak dapat dipindahkan karena berbeda unit dengan artikel yang menggunakannya.');
            }
        });

        static::deleting(function (ArticleCategory $category): void {
            if ($category->articles()->withTrashed()->exists()) {
                throw new DomainException('Kategori yang masih digunakan artikel tidak dapat dihapus.');
            }
        });
    }
}
