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
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('asset')->useDisk('local')->singleFile()
            ->acceptsMimeTypes(config('filament-editorjs.image_mime_types'));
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
