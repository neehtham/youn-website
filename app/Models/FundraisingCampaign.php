<?php

namespace App\Models;

use Athphane\FilamentEditorjs\Traits\ModelHasEditorJsComponent;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class FundraisingCampaign extends FundraisingInitiative
{
    use ModelHasEditorJsComponent;

    protected $fillable = [
        'title', 'title_dv', 'description', 'description_dv', 'slug', 'target_amount', 'currency',
        'starts_at', 'ends_at', 'cover_media_asset_id', 'feedback_enabled',
    ];

    protected function casts(): array
    {
        return [
            ...parent::casts(), 'description' => 'array', 'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime', 'feedback_enabled' => 'boolean',
        ];
    }

    public function deadline(): ?CarbonImmutable
    {
        return $this->ends_at;
    }

    public function routePrefix(): string
    {
        return 'fundraising';
    }

    public function registerMediaCollections(): void
    {
        parent::registerMediaCollections();
        $this->addMediaCollection($this->editorjsMediaCollectionName())
            ->useDisk('local')->acceptsMimeTypes(config('filament-editorjs.image_mime_types'));
    }

    // Photos can be referenced by either language and by the approved revision.
    public function findAndDeleteRemovedEditorJsMedia(): void {}

    public function imageAssets(): BelongsToMany
    {
        return $this->belongsToMany(MediaAsset::class, 'campaign_media_asset')->withPivot('sort_order')->orderByPivot('sort_order');
    }

    public function replaceImages(array $imageIds): void
    {
        DB::transaction(function () use ($imageIds): void {
            $campaign = self::lockForUpdate()->findOrFail($this->id);
            $order = [];
            foreach (array_values(array_unique($imageIds)) as $position => $assetId) {
                $order[$assetId] = ['sort_order' => $position];
            }
            $changes = $campaign->imageAssets()->sync($order);
            $campaign->syncMediaUsages('draft', 'campaign_gallery', array_keys($order));
            if (collect($changes)->contains(fn (array $ids): bool => $ids !== [])) {
                $campaign->markPendingRevision();
            }
        }, attempts: 3);

        $this->refresh();
    }

    public function draftSnapshot(): array
    {
        $snapshot = parent::draftSnapshot();
        $snapshot['starts_at'] = $this->starts_at?->toIso8601String();
        $snapshot['feedback_enabled'] = (bool) $this->feedback_enabled;
        $snapshot['images'] = $this->imageAssets->map->snapshot()->all();
        $assets = $this->inlineAssets();

        foreach ($snapshot['locales'] as $locale => &$copy) {
            $copy['description'] = ContentDocument::withAssetSnapshots(ContentDocument::normalize($copy['description']), $assets, $locale);
        }

        return $snapshot;
    }

    protected function publicationErrors(array $snapshot): array
    {
        $errors = parent::publicationErrors($snapshot);
        if (! $this->starts_at || ($this->ends_at && $this->ends_at->lte($this->starts_at))) {
            $errors[] = 'Set a campaign start time before the deadline.';
        }
        if (! $snapshot['cover']) {
            $errors[] = 'Select a campaign cover image.';
        }
        foreach ($snapshot['locales'] as $locale => $copy) {
            $missing = collect($copy['description']['blocks'])->where('type', 'image')
                ->contains(fn (array $block): bool => isset($block['data']['file']['asset_uuid']) && empty($block['data']['file']['asset_id']));
            if ($missing) {
                $errors[] = "Replace the missing library image in the {$locale} description.";
            }
        }

        return $errors;
    }

    protected function revisionFields(): array
    {
        return [...parent::revisionFields(), 'starts_at', 'ends_at', 'feedback_enabled'];
    }

    protected function publishedMediaIds(array $snapshot): array
    {
        return [
            ...parent::publishedMediaIds($snapshot),
            'campaign_gallery' => array_column($snapshot['images'] ?? [], 'id'),
            'editor_body' => collect($snapshot['locales'] ?? [])->flatMap(fn (array $copy) => collect($copy['description']['blocks'] ?? [])
                ->where('type', 'image')->pluck('data.file.asset_id')->filter()->all())->all(),
        ];
    }

    private function inlineAssets(): Collection
    {
        $uuids = ContentDocument::assetUuids($this->translate('description', 'en', fallback: false) ?? [])
            ->merge(ContentDocument::assetUuids($this->translate('description', 'dv', fallback: false) ?? []))->unique();

        return $uuids->isEmpty() ? collect() : MediaAsset::whereIn('uuid', $uuids)->get()->keyBy('uuid');
    }

    public function save(array $options = []): bool
    {
        return DB::transaction(function () use ($options): bool {
            $syncInline = $this->isDirty(['description', 'translations']);
            if (! parent::save($options)) {
                return false;
            }

            if ($syncInline) {
                $this->syncMediaUsages('draft', 'editor_body', $this->inlineAssets()->pluck('id'));
            }

            return true;
        });
    }

    protected function clearDraftMedia(): void
    {
        $this->imageAssets()->detach();
    }
}
