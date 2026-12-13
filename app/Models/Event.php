<?php

namespace App\Models;

use App\Models\Concerns\HasPageContent;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;

class Event extends Model implements HasMedia
{
    use HasPageContent;

    protected $fillable = ['title', 'slug', 'excerpt', 'content', 'published_verified_at'];

    protected $casts = [
        'content' => 'array',
        'published_verified_at' => 'datetime',
    ];

    public function news()
    {
        return $this->hasMany(News::class);
    }
}
