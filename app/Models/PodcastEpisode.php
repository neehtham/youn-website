<?php

namespace App\Models;

use App\Models\Concerns\HasPublishableRevisions;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Javaabu\Translatable\Contracts\JsonTranslatable;
use Javaabu\Translatable\JsonTranslatable\IsJsonTranslatable;

class PodcastEpisode extends Model implements JsonTranslatable
{
    use HasPublishableRevisions, IsJsonTranslatable;

    public const DESTINATIONS = [
        'youtube_url' => ['required', 'url:http,https', 'max:2048', 'regex:~^https?://(?:[a-z0-9-]+\.)*(?:youtube\.com|youtu\.be)/[^\s]+$~i'],
        'spotify_url' => ['required', 'url:http,https', 'max:2048', 'regex:~^https?://(?:[a-z0-9-]+\.)*spotify\.com/[^\s]+$~i'],
    ];

    protected array $translatable = ['title', 'description'];

    protected $attributes = ['lang' => 'en', 'feedback_enabled' => false];

    protected $fillable = [
        'title', 'title_dv', 'slug', 'description', 'description_dv',
        'cover_media_asset_id', 'youtube_url', 'spotify_url', 'feedback_enabled',
    ];

    protected $casts = ['feedback_enabled' => 'boolean', 'source_released_at' => 'datetime'];

    public function cover(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'cover_media_asset_id');
    }

    public function usages(): MorphMany
    {
        return $this->morphMany(MediaAssetUsage::class, 'usable');
    }

    protected function revisionFields(): array
    {
        return ['description', 'cover_media_asset_id', 'youtube_url', 'spotify_url', 'feedback_enabled'];
    }

    public function draftSnapshot(): array
    {
        $cover = $this->cover()->with('media')->firstOrFail();
        $snapshot = [
            'cover_media_asset_id' => $cover->id,
            'cover' => $cover->hasMedia('asset') ? $cover->uuid : null,
            'youtube_url' => $this->youtube_url,
            'spotify_url' => $this->spotify_url,
            'feedback_enabled' => $this->feedback_enabled,
        ];

        foreach (['en', 'dv'] as $locale) {
            $snapshot['locales'][$locale] = [
                'title' => $this->translate('title', $locale, fallback: false),
                'description' => $this->translate('description', $locale, fallback: false),
                'alt_text' => $cover->translate('alt_text', $locale, fallback: false),
            ];
        }

        return $snapshot;
    }

    public function publishFromConsole(): bool
    {
        abort_unless(app()->runningInConsole(), 403);

        return DB::transaction(function (): bool {
            $episode = self::lockForUpdate()->findOrFail($this->getKey());
            if ($episode->published_snapshot !== null || $episode->published_at !== null) {
                return false;
            }

            Validator::make($episode->getAttributes(), self::DESTINATIONS)->validate();
            $snapshot = $episode->draftSnapshot();
            // Preserve source-language metadata only in the public snapshot. Translation fields stay editable and blank.
            foreach ($snapshot['locales']['en'] as $field => $value) {
                if (blank($snapshot['locales']['dv'][$field])) {
                    $snapshot['locales']['dv'][$field] = $value;
                    $snapshot['locales']['dv']['original_fields'][] = $field;
                }
            }

            $episode->publishSnapshot($snapshot, null, $this->wasRecentlyCreated ? 'published_on_import' : 'published_by_command');

            return true;
        });
    }

    protected function publicationErrors(array $snapshot): array
    {
        $errors = [];
        if (! $snapshot['cover']) {
            $errors[] = 'Select an uploaded cover image.';
        }

        foreach ($snapshot['locales'] as $locale => $copy) {
            if (blank($copy['title']) || blank($copy['description']) || blank($copy['alt_text'])) {
                $errors[] = "Add a title, description and cover alternative text for {$locale}.";
            }
        }

        return $errors;
    }

    public function save(array $options = []): bool
    {
        if ($this->isDirty(['youtube_url', 'spotify_url']) || ! $this->exists) {
            Validator::make($this->getAttributes(), self::DESTINATIONS)->validate();
        }

        return DB::transaction(function () use ($options): bool {
            $draftChanged = ! $this->exists || $this->isDirty('cover_media_asset_id');
            $publicationChanged = $this->isDirty('published_snapshot');
            if (! parent::save($options)) {
                return false;
            }

            if ($draftChanged) {
                $this->syncCover('draft', $this->cover_media_asset_id);
            }
            if ($publicationChanged) {
                $this->syncCover('published', $this->published_snapshot['cover_media_asset_id'] ?? null);
            }

            return true;
        });
    }

    private function syncCover(string $state, ?int $assetId): void
    {
        $this->usages()->where('state', $state)->where('context', 'cover')->delete();
        if ($assetId !== null) {
            $this->usages()->create(['state' => $state, 'context' => 'cover', 'media_asset_id' => $assetId]);
        }
    }

    public function delete(): ?bool
    {
        return DB::transaction(function (): ?bool {
            if (self::lockForUpdate()->findOrFail($this->id)->published_snapshot !== null) {
                throw ValidationException::withMessages(['episode' => 'Unpublish this episode before deleting it.']);
            }

            $this->usages()->delete();

            return parent::delete();
        });
    }
}
