<?php

namespace App\Models;

use App\Models\Concerns\HasPageContent;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Javaabu\Translatable\Contracts\JsonTranslatable;
use Spatie\MediaLibrary\HasMedia;

class Event extends Model implements HasMedia, JsonTranslatable
{
    use HasPageContent, SoftDeletes {
        HasPageContent::delete as private deleteWithMediaUsages;
    }

    protected array $translatable = ['title', 'excerpt', 'content', 'location'];

    protected $attributes = ['lang' => 'en'];

    protected $fillable = ['feedback_enabled', 'title', 'slug', 'excerpt', 'content', 'published_verified_at', 'title_dv', 'content_dv', 'excerpt_dv', 'starts_at', 'ends_at', 'location', 'location_dv', 'cover_media_asset_id'];

    protected $casts = [
        'feedback_enabled' => 'boolean',
        'content' => 'array',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'published_verified_at' => 'datetime',
    ];

    public function canRemove(User $actor): bool
    {
        return $actor->canEditContent() && $this->published_snapshot === null
            && ($actor->isSuperAdmin() || ! News::linkedToEvent($this)->whereNotNull('published_snapshot')->exists());
    }

    public function delete(): ?bool
    {
        if (! $this->exists) {
            return null;
        }

        return DB::transaction(function (): ?bool {
            $event = static::withTrashed()->lockForUpdate()->findOrFail($this->getKey());
            if ($event->published_snapshot !== null) {
                throw ValidationException::withMessages(['event' => 'Unpublish this event before deleting it.']);
            }

            $linked = News::linkedToEvent($event)->lockForUpdate()->get();
            foreach ($linked as $story) {
                if ($story->published_snapshot !== null) {
                    $actor = auth()->user();
                    if (! $actor instanceof User || ! $actor->isSuperAdmin()) {
                        throw new AuthorizationException;
                    }
                    $story->unpublish($actor);
                }

                if ($story->event_id === $event->id) {
                    $story->event_id = null;
                }
                $story->forceFill(['needs_review' => true, 'is_highlighted' => false])->save();
            }

            // Historical event records remain soft-deleted. Release the draft cover FK as well as its usages.
            if ($event->cover_media_asset_id !== null) {
                $event->update(['cover_media_asset_id' => null]);
            }

            return $this->deleteWithMediaUsages();
        }, attempts: 3);
    }

    public function isUpcomingPublication(): bool
    {
        return ! $this->trashed() && $this->isPublished() && isset($this->published_snapshot['starts_at'])
            && CarbonImmutable::parse($this->published_snapshot['starts_at'])->gte(now());
    }

    public function donationOpportunities(): HasMany
    {
        return $this->hasMany(EventDonationOpportunity::class);
    }

    public function news(): HasMany
    {
        return $this->hasMany(News::class);
    }
}
