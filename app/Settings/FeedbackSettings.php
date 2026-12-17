<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class FeedbackSettings extends Settings
{
    public ?string $feedback_inbox_email;

    public static function group(): string
    {
        return 'feedback';
    }
}
