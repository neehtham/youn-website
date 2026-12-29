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

    protected $fillable = ['title', 'slug', 'content', 'published_verified_at', 'title_dv', 'content_dv'];

    protected $casts = [
        'content' => 'array',
        'published_verified_at' => 'datetime',
    ];
}
