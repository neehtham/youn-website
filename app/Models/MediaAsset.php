<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Javaabu\Translatable\Contracts\JsonTranslatable;
use Javaabu\Translatable\JsonTranslatable\IsJsonTranslatable;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class MediaAsset extends Model implements HasMedia, JsonTranslatable
{
    use InteractsWithMedia, IsJsonTranslatable;

    protected array $translatable = ['alt_text', 'caption'];

    protected $attributes = ['lang' => 'en'];

    protected $fillable = ['alt_text', 'alt_text_dv', 'caption', 'caption_dv'];

    protected static function booted(): void
    {
        static::creating(function (self $asset): void {
            $asset->uuid ??= Str::uuid()->toString();
            $asset->uploaded_by ??= auth()->id();
        });

        static::updated(function (self $asset): void {
            if (! $asset->wasChanged(['alt_text', 'caption', 'translations'])) {
                return;
            }

            $asset->usages()->where('state', 'published')->get()->groupBy('usable_type')
                ->each(function ($usages, string $type): void {
                    $model = MediaAssetUsage::getActualClassNameForMorph($type);
                    $model::whereKey($usages->pluck('usable_id')->unique()->all())->update(['has_pending_changes' => true]);
                });
        });
    }

    public function snapshot(): array
    {
        return [
            'id' => $this->getKey(),
            'uuid' => $this->uuid,
            'alt' => $this->localizedMetadata('alt_text'),
            'caption' => $this->localizedMetadata('caption'),
        ];
    }

    private function localizedMetadata(string $field): array
    {
        return [
            'en' => $this->translate($field, 'en', fallback: false),
            'dv' => $this->translate($field, 'dv', fallback: false),
        ];
    }

    public function isReadyForPublication(): bool
    {
        return $this->hasMedia('asset')
            && filled($this->translate('alt_text', 'en', fallback: false))
            && filled($this->translate('alt_text', 'dv', fallback: false))
            && (blank($this->translate('caption', 'en', fallback: false)) === blank($this->translate('caption', 'dv', fallback: false)));
    }

    public static function deliveryUrl(string $uuid): string
    {
        return route('media.asset', $uuid, absolute: false);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('asset')->useDisk('local')->singleFile()
            ->acceptsMimeTypes(config('filament-editorjs.image_mime_types'));
    }

    public function episodes(): HasMany
    {
        return $this->hasMany(PodcastEpisode::class, 'cover_media_asset_id');
    }

    public function usages(): HasMany
    {
        return $this->hasMany(MediaAssetUsage::class);
    }

    public function delete(): ?bool
    {
        return DB::transaction(function (): ?bool {
            self::lockForUpdate()->findOrFail($this->id);
            if ($this->usages()->exists()) {
                throw ValidationException::withMessages(['asset' => 'Remove this image from all drafts and publications first.']);
            }

            return parent::delete();
        });
    }
}
