<?php

namespace App\Models;

use App\Models\Concerns\HasPageContent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Javaabu\Translatable\Contracts\JsonTranslatable;
use Spatie\MediaLibrary\HasMedia;

class News extends Model implements HasMedia, JsonTranslatable
{
    use HasPageContent;

    protected array $translatable = ['title', 'excerpt', 'content'];

    protected $attributes = ['lang' => 'en'];

    protected $fillable = ['feedback_enabled', 'title', 'slug', 'content', 'event_id', 'published_verified_at', 'title_dv', 'content_dv', 'excerpt', 'excerpt_dv', 'cover_media_asset_id', 'is_highlighted', 'highlight_ends_at'];

    protected $casts = [
        'feedback_enabled' => 'boolean',
        'content' => 'array',
        'needs_review' => 'boolean',
        'is_highlighted' => 'boolean',
        'highlight_ends_at' => 'datetime',
        'published_verified_at' => 'datetime',
    ];

    public static function linkedToEvent(Event $event): Builder
    {
        return static::query()->where(function (Builder $query) use ($event): void {
            $query->where('event_id', $event->getKey())
                ->orWhere('published_snapshot->event_id', $event->getKey());
        });
    }

    public function galleryItems(): HasMany
    {
        return $this->hasMany(NewsGalleryItem::class)->orderBy('sort_order')->orderBy('id');
    }

    public function galleryChanged(): void
    {
        $this->syncMediaUsages('draft', 'news_gallery', $this->galleryItems()->pluck('media_asset_id'));
        $this->markPendingRevision();
    }

    public static function activeHighlight(string $locale): ?self
    {
        $story = static::query()->published($locale)
            ->where('id', DB::table('news_highlight')->select('news_id')->where('id', 1))->first();
        $deadline = $story?->published_snapshot['highlight_ends_at'] ?? null;

        return $deadline && Carbon::parse($deadline)->isFuture() ? $story : null;
    }

    protected function syncHighlight(?string $deadline): void
    {
        $slot = DB::table('news_highlight')->where('id', 1);

        if ($deadline && Carbon::parse($deadline)->isFuture()) {
            $slot->update(['news_id' => $this->id]);
        } else {
            $slot->where('news_id', $this->id)->update(['news_id' => null]);
        }
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }
}
