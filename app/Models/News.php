<?php

namespace App\Models;

use App\Models\Concerns\HasPageContent;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;

class News extends Model implements HasMedia
{
    use HasPageContent;

    protected $fillable = ['title', 'slug', 'content', 'event_id', 'published_verified_at'];

    protected $casts = [
        'content' => 'array',
        'published_verified_at' => 'datetime',
    ];

    public function event()
    {
        return $this->belongsTo(Event::class);
    }
}
