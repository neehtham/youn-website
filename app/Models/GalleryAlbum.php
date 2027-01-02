<?php

namespace App\Models;

use App\Models\Concerns\HasPublishableRevisions;
use App\Models\Concerns\TracksMediaAssetUsage;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Javaabu\Translatable\Contracts\JsonTranslatable;
use Javaabu\Translatable\JsonTranslatable\IsJsonTranslatable;

class GalleryAlbum extends Model implements JsonTranslatable
{
    use HasFactory, HasPublishableRevisions, IsJsonTranslatable, TracksMediaAssetUsage;

    protected $attributes = ['lang' => 'en'];

    protected $fillable = ['title', 'title_dv', 'slug', 'description', 'description_dv', 'album_date', 'cover_media_asset_id', 'feedback_enabled'];

    protected array $translatable = ['title', 'description'];

    protected $casts = ['album_date' => 'date', 'feedback_enabled' => 'boolean'];

    public function cover(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'cover_media_asset_id');
    }

    public function imageAssets(): BelongsToMany
    {
        return $this->belongsToMany(MediaAsset::class)->withPivot('sort_order')->orderByPivot('sort_order');
    }

    public function replaceImages(array $imageIds): void
    {
        DB::transaction(function () use ($imageIds): void {
            $album = self::lockForUpdate()->findOrFail($this->id);
            $order = [];
            foreach (array_values(array_unique($imageIds)) as $position => $assetId) {
                $order[$assetId] = ['sort_order' => $position];
            }
            $changes = $album->imageAssets()->sync($order);
            $album->syncMediaUsages('draft', 'album_item', array_keys($order));
            if (collect($changes)->contains(fn (array $ids): bool => $ids !== [])) {
                $album->markPendingRevision();
            }
        });
        $this->refresh();
    }

    public function draftSnapshot(): array
    {
        $locales = [];
        foreach (['en', 'dv'] as $locale) {
            $locales[$locale] = [
                'title' => $this->translate('title', $locale, fallback: false),
                'description' => $this->translate('description', $locale, fallback: false),
            ];
        }

        return [
            'locales' => $locales,
            'album_date' => $this->album_date?->toDateString(),
            'feedback_enabled' => (bool) $this->feedback_enabled,
            'cover' => $this->cover?->snapshot(),
            'images' => $this->imageAssets->map->snapshot()->all(),
        ];
    }

    protected function revisionFields(): array
    {
        return ['description', 'album_date', 'cover_media_asset_id', 'feedback_enabled'];
    }

    protected function publicationErrors(array $snapshot): array
    {
        $errors = [];
        foreach ($snapshot['locales'] as $locale => $copy) {
            if (blank($copy['title']) || blank($copy['description'])) {
                $errors[] = "Add a title and description for {$locale}.";
            }
        }

        if (! $snapshot['album_date'] || ! $snapshot['cover'] || ! $snapshot['images']) {
            $errors[] = 'Select an album date, a cover and at least one image.';
        }

        $assets = MediaAsset::with('media')->whereKey(array_filter([
            $snapshot['cover']['id'] ?? null, ...array_column($snapshot['images'], 'id'),
        ]))->get();
        if ($assets->contains(fn (MediaAsset $asset): bool => ! $asset->isReadyForPublication())) {
            $errors[] = 'All album images need a file and complete bilingual metadata.';
        }

        return $errors;
    }

    public function save(array $options = []): bool
    {
        return DB::transaction(function () use ($options): bool {
            $syncDraft = ! $this->exists || $this->isDirty('cover_media_asset_id');
            $syncPublished = $this->isDirty('published_snapshot');
            if (! parent::save($options)) {
                return false;
            }

            if ($syncDraft) {
                $this->syncMediaUsages('draft', 'cover', [$this->cover_media_asset_id]);
            }
            if ($syncPublished) {
                $this->syncMediaUsages('published', 'cover', [$this->published_snapshot['cover']['id'] ?? null]);
                $this->syncMediaUsages('published', 'album_item', array_column($this->published_snapshot['images'] ?? [], 'id'));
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
            $album = self::lockForUpdate()->findOrFail($this->id);
            if ($album->published_snapshot !== null) {
                throw ValidationException::withMessages(['publication' => 'Unpublish this album before deleting it.']);
            }

            $album->usages()->delete();

            return parent::delete();
        });
    }
}
