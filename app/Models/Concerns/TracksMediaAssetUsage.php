<?php

namespace App\Models\Concerns;

use App\Models\MediaAssetUsage;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait TracksMediaAssetUsage
{
    public function usages(): MorphMany
    {
        return $this->morphMany(MediaAssetUsage::class, 'usable');
    }

    /** @param iterable<int|string|null> $assetIds */
    protected function syncMediaUsages(string $state, string $context, iterable $assetIds): void
    {
        $ids = collect($assetIds)->filter()->map(fn ($id): int => (int) $id)->unique()->values();
        $usages = $this->usages()->where('state', $state)->where('context', $context);
        (clone $usages)->whereNotIn('media_asset_id', $ids)->delete();
        $existing = $usages->pluck('media_asset_id');

        $this->usages()->createMany($ids->diff($existing)->map(fn (int $id): array => [
            'state' => $state, 'context' => $context, 'media_asset_id' => $id,
        ])->all());
    }
}
