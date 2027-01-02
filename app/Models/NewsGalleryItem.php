<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Javaabu\Translatable\Contracts\JsonTranslatable;
use Javaabu\Translatable\JsonTranslatable\IsJsonTranslatable;

class NewsGalleryItem extends Model implements JsonTranslatable
{
    use HasFactory, IsJsonTranslatable;

    protected $attributes = ['lang' => 'en'];

    protected $fillable = ['media_asset_id', 'alt_text', 'alt_text_dv', 'caption', 'caption_dv', 'sort_order'];

    protected array $translatable = ['alt_text', 'caption'];

    public function news(): BelongsTo
    {
        return $this->belongsTo(News::class);
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'media_asset_id');
    }

    public function snapshot(): array
    {
        return [
            'id' => $this->asset ? 'news-gallery-'.$this->getKey() : $this->legacy_media_uuid,
            'gallery_item_id' => $this->getKey(),
            'asset_id' => $this->media_asset_id,
            'asset_uuid' => $this->asset?->uuid,
            'alt' => [
                'en' => $this->translate('alt_text', 'en', fallback: false),
                'dv' => $this->translate('alt_text', 'dv', fallback: false),
            ],
            'caption' => [
                'en' => $this->translate('caption', 'en', fallback: false),
                'dv' => $this->translate('caption', 'dv', fallback: false),
            ],
        ];
    }

    public function save(array $options = []): bool
    {
        return DB::transaction(function () use ($options): bool {
            $news = $this->news()->lockForUpdate()->firstOrFail();
            $saved = parent::save($options);
            if ($saved) {
                $news->galleryChanged();
            }

            return $saved;
        });
    }

    public function delete(): ?bool
    {
        return DB::transaction(function (): ?bool {
            $news = $this->news()->lockForUpdate()->firstOrFail();
            $deleted = parent::delete();
            if ($deleted) {
                $news->galleryChanged();
            }

            return $deleted;
        });
    }
}
