<?php

namespace App\Models;

use App\Enums\ArticleStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\ValidationException;

class Article extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'organizational_unit_id',
        'article_category_id',
        'article_type_id',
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
            'status' => ArticleStatus::class,
            'published_at' => 'datetime',
            'has_been_published' => 'boolean',
        ];
    }

    public function organizationalUnit(): BelongsTo
    {
        return $this->belongsTo(OrganizationalUnit::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function articleCategory(): BelongsTo
    {
        return $this->belongsTo(ArticleCategory::class);
    }

    public function articleType(): BelongsTo
    {
        return $this->belongsTo(ArticleType::class);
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
        return $query->where('status', ArticleStatus::Published->value)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function scopeDrafts(Builder $query): Builder
    {
        return $query->where('status', ArticleStatus::Draft->value);
    }

    public function scopeArchived(Builder $query): Builder
    {
        return $query->where('status', ArticleStatus::Archived->value);
    }

    protected static function booted(): void
    {
        static::saving(function (Article $article): void {
            $article->validateCategory();
            $article->validateType();

            $wasEverPublished = $article->exists && (
                (bool) $article->getRawOriginal('has_been_published')
                || $article->getRawOriginal('status') === ArticleStatus::Published->value
                || $article->getRawOriginal('published_at') !== null
            );

            if ($article->status === ArticleStatus::Published || $wasEverPublished) {
                $article->has_been_published = true;
            }

            if ($article->exists && $article->getRawOriginal('published_at') !== null
                && $article->isDirty('published_at') && $article->published_at === null) {
                throw ValidationException::withMessages([
                    'published_at' => 'Tanggal publikasi historis artikel tidak dapat dihapus.',
                ]);
            }

            if ($article->exists && $article->isDirty('slug')
                && ((bool) $article->getRawOriginal('has_been_published')
                    || $article->getRawOriginal('status') === ArticleStatus::Published->value
                    || $article->getRawOriginal('published_at') !== null)) {
                throw ValidationException::withMessages([
                    'slug' => 'Slug artikel tidak dapat diubah setelah artikel diterbitkan.',
                ]);
            }
        });
    }

    private function validateCategory(): void
    {
        if ($this->article_category_id === null) {
            return;
        }

        $category = ArticleCategory::query()->find($this->article_category_id);
        if ($category === null || ! $category->isUsableForUnit((int) $this->organizational_unit_id)) {
            throw ValidationException::withMessages([
                'article_category_id' => 'Kategori artikel harus umum atau berasal dari unit artikel yang sama.',
            ]);
        }

        $isNewAssignment = ! $this->exists
            || (int) $this->getRawOriginal('article_category_id') !== (int) $this->article_category_id;

        if ($isNewAssignment && ! $category->is_active) {
            throw ValidationException::withMessages([
                'article_category_id' => 'Kategori artikel nonaktif tidak tersedia untuk artikel baru.',
            ]);
        }
    }

    private function validateType(): void
    {
        if ($this->article_type_id === null) {
            return;
        }

        $type = ArticleType::query()->find($this->article_type_id);
        if ($type === null || ! $type->isUsableForUnit((int) $this->organizational_unit_id)) {
            throw ValidationException::withMessages([
                'article_type_id' => 'Jenis artikel harus umum atau berasal dari unit artikel yang sama.',
            ]);
        }

        $isNewAssignment = ! $this->exists
            || (int) $this->getRawOriginal('article_type_id') !== (int) $this->article_type_id;

        if ($isNewAssignment && ! $type->is_active) {
            throw ValidationException::withMessages([
                'article_type_id' => 'Jenis artikel nonaktif tidak tersedia untuk artikel baru.',
            ]);
        }
    }
}
