<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class MediaAssetUsage extends Model
{
    protected $fillable = ['media_asset_id', 'context', 'state'];

    public function usable(): MorphTo
    {
        return $this->morphTo();
    }
}
