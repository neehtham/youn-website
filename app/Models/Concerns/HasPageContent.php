<?php

namespace App\Models\Concerns;

use Athphane\FilamentEditorjs\Traits\ModelHasEditorJsComponent;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Spatie\MediaLibrary\InteractsWithMedia;

trait HasPageContent
{
    use InteractsWithMedia, ModelHasEditorJsComponent;

    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('published_verified_at', '<=', now());
    }

    public function isPublished(): bool
    {
        return $this->published_verified_at?->lte(now()) ?? false;
    }

    public function registerMediaCollections(): void
    {
        $imageTypes = config('filament-editorjs.image_mime_types');

        $this->addMediaCollection($this->editorjsMediaCollectionName())->useDisk('local')->acceptsMimeTypes($imageTypes);
        $this->addMediaCollection('cover')->useDisk('local')->acceptsMimeTypes($imageTypes)->singleFile();
        $this->addMediaCollection('gallery')->useDisk('local')->acceptsMimeTypes($imageTypes);
    }
}
