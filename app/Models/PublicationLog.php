<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PublicationLog extends Model
{
    public $timestamps = false;

    protected $fillable = ['publishable_type', 'publishable_id', 'action', 'actor_id', 'snapshot', 'occurred_at'];

    protected $casts = ['snapshot' => 'array', 'occurred_at' => 'datetime'];
}
