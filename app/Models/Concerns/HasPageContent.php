<?php

namespace App\Models\Concerns;

use Athphane\FilamentEditorjs\Traits\ModelHasEditorJsComponent;
use Javaabu\Translatable\JsonTranslatable\IsJsonTranslatable;
use Spatie\MediaLibrary\InteractsWithMedia;

trait HasPageContent
{
    use HasPublishableRevisions, InteractsWithMedia, IsJsonTranslatable, ModelHasEditorJsComponent;

    // Both language drafts and published snapshots can reference an inline image.
    public function findAndDeleteRemovedEditorJsMedia(): void {}

    public function registerMediaCollections(): void
    {
        $imageTypes = config('filament-editorjs.image_mime_types');

        $this->addMediaCollection($this->editorjsMediaCollectionName())->useDisk('local')->acceptsMimeTypes($imageTypes);
        $this->addMediaCollection('cover')->useDisk('local')->acceptsMimeTypes($imageTypes);
        $this->addMediaCollection('gallery')->useDisk('local')->acceptsMimeTypes($imageTypes);
    }
}
