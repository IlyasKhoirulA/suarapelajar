<?php

namespace App\Models;

use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ArticleType extends Model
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
        return $this->hasMany(Article::class, 'article_type_id');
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
        static::saving(function (ArticleType $type): void {
            if ($type->exists && $type->isDirty('organizational_unit_id')
                && $type->organizational_unit_id !== null
                && $type->articles()->withTrashed()
                    ->where('organizational_unit_id', '!=', $type->organizational_unit_id)
                    ->exists()) {
                throw new DomainException('Jenis artikel tidak dapat dipindahkan karena berbeda unit dengan artikel yang menggunakannya.');
            }
        });

        static::deleting(function (ArticleType $type): void {
            if ($type->articles()->withTrashed()->exists()) {
                throw new DomainException('Jenis artikel yang masih digunakan tidak dapat dihapus.');
            }
        });
    }
}
