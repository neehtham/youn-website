<?php

namespace App\Models\Concerns;

use App\Models\ContentDocument;
use App\Models\Event;
use App\Models\News;
use Athphane\FilamentEditorjs\Traits\ModelHasEditorJsComponent;
use Javaabu\Translatable\JsonTranslatable\IsJsonTranslatable;
use Spatie\MediaLibrary\InteractsWithMedia;

trait HasPageContent
{
    use HasPublishableRevisions, InteractsWithMedia, IsJsonTranslatable, ModelHasEditorJsComponent;

    // Both language drafts and published snapshots can reference an inline image.
    public function findAndDeleteRemovedEditorJsMedia(): void {}

    protected function revisionFields(): array
    {
        return ['excerpt', 'content', 'event_id'];
    }

    public function draftSnapshot(array $locales = ['en', 'dv']): array
    {
        $snapshot = ['event_id' => $this->event_id, 'locales' => []];
        foreach ($locales as $locale) {
            $snapshot['locales'][$locale] = [
                'title' => $this->translate('title', $locale, fallback: false),
                'excerpt' => ($this instanceof Event || $this instanceof News) ? $this->translate('excerpt', $locale, fallback: false) : null,
                'content' => ContentDocument::normalize($this->translate('content', $locale, fallback: false)),
            ];
        }

        $snapshot['cover'] = $this->getMedia('cover')->first(fn ($media) => ! $media->getCustomProperty('draft_removed'))?->uuid;
        $snapshot['gallery'] = $this->getMedia('gallery')
            ->reject(fn ($media) => $media->getCustomProperty('draft_removed'))
            ->map(fn ($media) => ['id' => $media->uuid, 'alt' => ['en' => $media->name, 'dv' => $media->getCustomProperty('alt_dv')]])
            ->values()->all();

        return $snapshot;
    }

    protected function publicationErrors(array $snapshot): array
    {
        $errors = [];
        foreach ($snapshot['locales'] as $locale => $translation) {
            if (blank($translation['title']) || empty($translation['content']['blocks'])
                || (($this instanceof Event || $this instanceof News) && blank($translation['excerpt']))) {
                $errors[] = "Complete the required title, summary (for events and news) and body for {$locale}.";
            }
        }

        if ($this instanceof News && $this->event_id && ! $this->event()->lockForUpdate()->first()?->isPublished()) {
            $errors[] = 'Publish the related event first.';
        }

        return $errors;
    }

    public function registerMediaCollections(): void
    {
        $imageTypes = config('filament-editorjs.image_mime_types');

        $this->addMediaCollection($this->editorjsMediaCollectionName())->useDisk('local')->acceptsMimeTypes($imageTypes);
        $this->addMediaCollection('cover')->useDisk('local')->acceptsMimeTypes($imageTypes);
        $this->addMediaCollection('gallery')->useDisk('local')->acceptsMimeTypes($imageTypes);
    }
}
