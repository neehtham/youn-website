<?php

namespace App\Models;

use App\Models\Concerns\HasPageContent;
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
    use HasPageContent, SoftDeletes;

    protected array $translatable = ['title', 'excerpt', 'content'];

    protected $attributes = ['lang' => 'en'];

    protected $fillable = ['title', 'slug', 'excerpt', 'content', 'published_verified_at', 'title_dv', 'content_dv', 'excerpt_dv'];

    protected $casts = [
        'content' => 'array',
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

            return parent::delete();
        }, attempts: 3);
    }

    public function news(): HasMany
    {
        return $this->hasMany(News::class);
    }
}
