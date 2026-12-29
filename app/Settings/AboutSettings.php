<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class AboutSettings extends Settings
{
    public bool $use_published_page;

    public array $introduction;

    public array $vision;

    public array $mission;

    public static function group(): string
    {
        return 'about';
    }

    public function publicDetails(string $locale): array
    {
        return [
            'introduction' => $this->introduction[$locale],
            'vision' => $this->vision[$locale],
            'mission' => $this->mission[$locale],
        ];
    }
}
