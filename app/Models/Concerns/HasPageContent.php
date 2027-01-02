<?php

namespace App\Models\Concerns;

use App\Models\ContentDocument;
use App\Models\Event;
use App\Models\MediaAsset;
use App\Models\News;
use Athphane\FilamentEditorjs\Traits\ModelHasEditorJsComponent;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Javaabu\Translatable\JsonTranslatable\IsJsonTranslatable;
use Spatie\MediaLibrary\InteractsWithMedia;

trait HasPageContent
{
    use HasPublishableRevisions, InteractsWithMedia, IsJsonTranslatable, ModelHasEditorJsComponent, TracksMediaAssetUsage;

    // Both language drafts and published snapshots can reference an inline image.
    public function findAndDeleteRemovedEditorJsMedia(): void {}

    protected function revisionFields(): array
    {
        return ['excerpt', 'content', 'event_id', 'feedback_enabled', 'cover_media_asset_id', 'starts_at', 'ends_at', 'location', 'is_highlighted', 'highlight_ends_at'];
    }

    public function draftSnapshot(array $locales = ['en', 'dv']): array
    {
        $snapshot = ['feedback_enabled' => (bool) $this->feedback_enabled, 'event_id' => $this->event_id, 'locales' => []];
        foreach ($locales as $locale) {
            $snapshot['locales'][$locale] = [
                'title' => $this->translate('title', $locale, fallback: false),
                'excerpt' => ($this instanceof Event || $this instanceof News) ? $this->translate('excerpt', $locale, fallback: false) : null,
                'content' => ContentDocument::normalize($this->translate('content', $locale, fallback: false)),
            ];
        }

        $assets = $this->inlineAssets($snapshot['locales']);
        foreach ($snapshot['locales'] as $locale => &$copy) {
            $copy['content'] = ContentDocument::withAssetSnapshots($copy['content'], $assets, $locale);
        }
        unset($copy);

        if ($this->cover_media_asset_id) {
            $snapshot['cover_asset'] = $this->cover?->snapshot();
        }

        $snapshot['cover'] = $this->getMedia('cover')->first(fn ($media) => ! $media->getCustomProperty('draft_removed'))?->uuid;
        $snapshot['gallery'] = $this->getMedia('gallery')
            ->reject(fn ($media) => $media->getCustomProperty('draft_removed') || $media->getCustomProperty('managed_news_gallery'))
            ->map(fn ($media) => ['id' => $media->uuid, 'alt' => ['en' => $media->name, 'dv' => $media->getCustomProperty('alt_dv')]])
            ->values()->all();

        if ($this instanceof Event) {
            $snapshot['starts_at'] = $this->starts_at?->toIso8601String();
            $snapshot['ends_at'] = $this->ends_at?->toIso8601String();
            foreach ($locales as $locale) {
                $snapshot['locales'][$locale]['location'] = $this->translate('location', $locale, fallback: false);
            }
        }

        if ($this instanceof News) {
            $snapshot['highlight_ends_at'] = $this->is_highlighted ? $this->highlight_ends_at?->toIso8601String() : null;

            // The foundation migration can build a snapshot before this relation exists.
            if (array_key_exists('cover_media_asset_id', $this->getAttributes())) {
                array_push($snapshot['gallery'], ...$this->galleryItems()->with('asset')->get()->map->snapshot()->all());
            }
        }

        return $snapshot;
    }

    protected function publicationErrors(array $snapshot): array
    {
        $errors = [];
        foreach ($snapshot['locales'] as $locale => $translation) {
            foreach ($translation['content']['blocks'] as $block) {
                if ($block['type'] === 'image' && isset($block['data']['file']['asset_uuid']) && empty($block['data']['file']['asset_id'])) {
                    $errors[] = "Replace the missing library image in the {$locale} body.";
                    break;
                }
            }

            if (blank($translation['title']) || empty($translation['content']['blocks'])
                || (($this instanceof Event || $this instanceof News) && blank($translation['excerpt']))) {
                $errors[] = "Complete the required title, summary (for events and news) and body for {$locale}.";
            }
        }

        if ($this instanceof News && $this->event_id && ! $this->event()->lockForUpdate()->first()?->isPublished()) {
            $errors[] = 'Publish the related event first.';
        }

        if ($this instanceof Event) {
            if (! $this->starts_at || $this->ends_at?->lt($this->starts_at)) {
                $errors[] = 'Set a start date and an end date at or after the start, if applicable.';
            }
            foreach ($snapshot['locales'] as $locale => $copy) {
                if (blank($copy['location'])) {
                    $errors[] = "Add a location for {$locale}.";
                }
            }
        }

        if ($this instanceof News) {
            if ($this->is_highlighted && ! $this->highlight_ends_at) {
                $errors[] = 'Set a countdown end time or disable the highlight.';
            }
            foreach ($snapshot['gallery'] as $image) {
                if (isset($image['gallery_item_id']) && (blank($image['alt']['en']) || blank($image['alt']['dv'])
                    || blank($image['caption']['en']) !== blank($image['caption']['dv']))) {
                    $errors[] = 'Give every news gallery image both alternative texts and translate any caption.';
                    break;
                }
            }
        }

        $assetIds = collect($this->snapshotMedia($snapshot))->flatten()->unique();
        $assets = $assetIds->isEmpty() ? collect() : MediaAsset::with('media')->whereKey($assetIds->all())->get();
        if ($assets->count() !== $assetIds->count() || $assets->contains(fn (MediaAsset $asset): bool => ! $asset->isReadyForPublication())) {
            $errors[] = 'All selected library images need a file and complete bilingual metadata.';
        }

        return $errors;
    }

    public function cover(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'cover_media_asset_id');
    }

    public function save(array $options = []): bool
    {
        return DB::transaction(function () use ($options): bool {
            $syncCover = $this->isDirty('cover_media_asset_id');
            $syncDraft = $this->isDirty(['content', 'translations']) || ! $this->exists;
            $previousInline = ContentDocument::assetUuids($this->getOriginal('content') ?? [])
                ->isNotEmpty() || ContentDocument::assetUuids(data_get($this->getOriginal('translations'), 'dv.content') ?? [])->isNotEmpty();
            $previous = $this->getOriginal('published_snapshot') ?? [];
            $publication = $this->getAttribute('published_snapshot') ?? [];
            $syncPublished = $this->isDirty('published_snapshot');
            if (! parent::save($options)) {
                return false;
            }

            if ($syncCover) {
                $this->syncMediaUsages('draft', 'cover', [$this->cover_media_asset_id]);
            }
            if ($syncDraft) {
                $copy = [
                    ['content' => $this->translate('content', 'en', fallback: false)],
                    ['content' => $this->translate('content', 'dv', fallback: false)],
                ];
                $inline = $this->inlineAssets($copy)->pluck('id');
                if ($inline->isNotEmpty() || $previousInline) {
                    $this->syncMediaUsages('draft', 'editor_body', $inline);
                }
            }
            if ($syncPublished) {
                $oldMedia = $this->snapshotMedia($previous);
                foreach ($this->snapshotMedia($publication) as $context => $ids) {
                    if ($ids || $oldMedia[$context]) {
                        $this->syncMediaUsages('published', $context, $ids);
                    }
                }
            }

            return true;
        });
    }

    public function delete(): ?bool
    {
        if (! $this->exists) {
            return null;
        }

        return DB::transaction(function (): ?bool {
            $record = static::lockForUpdate()->findOrFail($this->getKey());
            if ($record->published_snapshot !== null) {
                throw ValidationException::withMessages(['publication' => 'Unpublish this item before deleting it.']);
            }

            $record->usages()->delete();

            return parent::delete();
        });
    }

    private function inlineAssets(array $locales): Collection
    {
        $uuids = collect($locales)->flatMap(fn (array $copy) => ContentDocument::assetUuids($copy['content'] ?? [])->all())->unique();

        return $uuids->isEmpty() ? collect() : MediaAsset::whereIn('uuid', $uuids)->get()->keyBy('uuid');
    }

    private function snapshotMedia(array $snapshot): array
    {
        return [
            'cover' => array_filter([$snapshot['cover_asset']['id'] ?? null]),
            'editor_body' => collect($snapshot['locales'] ?? [])->flatMap(fn (array $copy) => collect($copy['content']['blocks'])
                ->where('type', 'image')->pluck('data.file.asset_id')->filter()->all())->all(),
            'news_gallery' => array_values(array_filter(array_column($snapshot['gallery'] ?? [], 'asset_id'))),
        ];
    }

    public function registerMediaCollections(): void
    {
        $imageTypes = config('filament-editorjs.image_mime_types');

        $this->addMediaCollection($this->editorjsMediaCollectionName())->useDisk('local')->acceptsMimeTypes($imageTypes);
        $this->addMediaCollection('cover')->useDisk('local')->acceptsMimeTypes($imageTypes);
        $this->addMediaCollection('gallery')->useDisk('local')->acceptsMimeTypes($imageTypes);
    }
}
