<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;

class DonationInquiry extends VisitorSubmission
{
    use HasFactory;

    protected $attributes = ['type' => 'general', 'status' => 'open'];
}
