<?php

namespace App\Models;

use App\Enums\NewsStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\ValidationException;

class News extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'organizational_unit_id',
        'category_id',
        'user_id',
        'title',
        'slug',
        'excerpt',
        'content',
        'author_name',
        'featured_image_path',
        'status',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => NewsStatus::class,
            'published_at' => 'datetime',
        ];
    }

    public function organizationalUnit(): BelongsTo
    {
        return $this->belongsTo(OrganizationalUnit::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        $visibleUnitIds = OrganizationalUnit::query()
            ->visibleTo($user)
            ->select('organizational_units.id');

        return $query->whereIn('organizational_unit_id', $visibleUnitIds);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', NewsStatus::Published->value)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function scopeDrafts(Builder $query): Builder
    {
        return $query->where('status', NewsStatus::Draft->value);
    }

    public function scopeArchived(Builder $query): Builder
    {
        return $query->where('status', NewsStatus::Archived->value);
    }

    public function categoryMatchesOrganizationalUnit(): bool
    {
        if ($this->category_id === null) {
            return true;
        }

        $category = Category::query()->find($this->category_id);

        return $category !== null
            && $category->isUsableForUnit((int) $this->organizational_unit_id);
    }

    protected static function booted(): void
    {
        static::saving(function (News $news): void {
            if (! $news->categoryMatchesOrganizationalUnit()) {
                throw ValidationException::withMessages([
                    'category_id' => 'Kategori harus umum atau berasal dari unit organisasi berita yang sama.',
                ]);
            }
        });
    }
}
