<?php

namespace App\Models;

use App\Models\Concerns\HasPageContent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Javaabu\Translatable\Contracts\JsonTranslatable;
use Spatie\MediaLibrary\HasMedia;

class News extends Model implements HasMedia, JsonTranslatable
{
    use HasPageContent;

    protected array $translatable = ['title', 'excerpt', 'content'];

    protected $attributes = ['lang' => 'en'];

    protected $fillable = ['title', 'slug', 'content', 'event_id', 'published_verified_at', 'title_dv', 'content_dv', 'excerpt', 'excerpt_dv'];

    protected $casts = [
        'content' => 'array',
        'needs_review' => 'boolean',
        'is_highlighted' => 'boolean',
        'published_verified_at' => 'datetime',
    ];

    public static function linkedToEvent(Event $event): Builder
    {
        return static::query()->where(function (Builder $query) use ($event): void {
            $query->where('event_id', $event->getKey())
                ->orWhere('published_snapshot->event_id', $event->getKey());
        });
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }
}
