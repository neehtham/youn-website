<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class FundraisingProgressLog extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = ['previous_amount', 'new_amount', 'currency', 'changed_by'];

    protected $casts = ['previous_amount' => 'decimal:2', 'new_amount' => 'decimal:2'];

    public function fundraisable(): MorphTo
    {
        return $this->morphTo();
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by')->withTrashed();
    }
}
