<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class FeedbackSubmission extends VisitorSubmission
{
    use HasFactory;

    public function feedbackable(): MorphTo
    {
        return $this->morphTo();
    }
}
