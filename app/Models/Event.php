<?php

namespace App\Models;

use App\Enums\EventStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\ValidationException;

class Event extends Model
{
    /** @use HasFactory<\Database\Factories\EventFactory> */
    use HasFactory;

    use SoftDeletes;

    protected $fillable = [
        'organizational_unit_id',
        'user_id',
        'title',
        'slug',
        'excerpt',
        'content',
        'location',
        'organizer',
        'featured_image_path',
        'start_at',
        'end_at',
        'status',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'published_at' => 'datetime',
            'status' => EventStatus::class,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function organizationalUnit(): BelongsTo
    {
        return $this->belongsTo(OrganizationalUnit::class);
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

    /*
    |--------------------------------------------------------------------------
    | Query Scopes
    |--------------------------------------------------------------------------
    */

    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('status', EventStatus::Published->value)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function scopeDrafts(Builder $query): Builder
    {
        return $query->where('status', EventStatus::Draft->value);
    }

    public function scopeArchived(Builder $query): Builder
    {
        return $query->where('status', EventStatus::Archived->value);
    }

    /*
    |--------------------------------------------------------------------------
    | Model Validation
    |--------------------------------------------------------------------------
    */

    protected static function booted(): void
    {
        static::saving(function (Event $event): void {
            if (
                $event->end_at !== null
                && $event->end_at->lt($event->start_at)
            ) {
                throw ValidationException::withMessages([
                    'end_at' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
                ]);
            }
        });
    }
}
