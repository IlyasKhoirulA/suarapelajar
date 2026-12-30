<?php

namespace App\Models;

use App\Enums\GalleryAlbumStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class GalleryAlbum extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'organizational_unit_id',
        'user_id',
        'title',
        'slug',
        'description',
        'status',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => GalleryAlbumStatus::class,
            'published_at' => 'datetime',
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

    public function photos(): HasMany
    {
        return $this->hasMany(GalleryPhoto::class)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function coverPhoto(): HasMany
    {
        return $this->photos();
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
        return $query
            ->where('status', GalleryAlbumStatus::Published->value)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function scopeDrafts(Builder $query): Builder
    {
        return $query->where('status', GalleryAlbumStatus::Draft->value);
    }

    public function scopeArchived(Builder $query): Builder
    {
        return $query->where('status', GalleryAlbumStatus::Archived->value);
    }
}
