<?php

namespace App\Models;

use App\Models\Concerns\HasPageContent;
use Illuminate\Database\Eloquent\Model;
use Javaabu\Translatable\Contracts\JsonTranslatable;
use Spatie\MediaLibrary\HasMedia;

class Page extends Model implements HasMedia, JsonTranslatable
{
    use HasPageContent;

    protected array $translatable = ['title', 'content'];

    protected $attributes = ['lang' => 'en'];

    protected $fillable = ['feedback_enabled', 'title', 'slug', 'content', 'published_verified_at', 'title_dv', 'content_dv', 'cover_media_asset_id'];

    protected $casts = [
        'feedback_enabled' => 'boolean',
        'content' => 'array',
        'published_verified_at' => 'datetime',
    ];
}
