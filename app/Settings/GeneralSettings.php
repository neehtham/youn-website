<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class GeneralSettings extends Settings
{
    public const SECTIONS = [
        'home' => 'Home', 'about' => 'About', 'news' => 'News', 'events' => 'Programmes',
        'podcast' => 'Unified podcast', 'donate' => 'Donations', 'gallery' => 'Gallery', 'fundraising' => 'Fundraising',
    ];

    public string $timezone;

    public array $feedback_enabled_sections;

    public static function group(): string
    {
        return 'general';
    }
}
