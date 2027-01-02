<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class WebsiteSettings extends Settings
{
    public const LOGO_TYPES = ['image/png', 'image/jpeg', 'image/webp'];

    public const PLATFORMS = [
        'Instagram' => 'instagram', 'Facebook' => 'facebook', 'TikTok' => 'tiktok',
        'YouTube' => 'youtube', 'LinkedIn' => 'linkedin', 'X' => 'twitter',
        'WhatsApp' => 'whatsapp', 'Telegram' => 'telegram', 'Discord' => 'discord',
        'Spotify' => 'headphones',
    ];

    public ?string $logo;

    public array $name;

    public string $contact_email;

    public ?string $phone;

    public array $address;

    public ?string $social_handle;

    public array $socials;

    public array $links;

    public static function group(): string
    {
        return 'website';
    }

    public function logoUrl(): ?string
    {
        return $this->logo ? route('website.logo', basename($this->logo), absolute: false) : null;
    }

    public function publicDetails(string $locale): array
    {
        return [
            'name' => $this->name[$locale],
            'logo_url' => $this->logoUrl(),
            'email' => $this->contact_email,
            'phone' => $this->phone,
            'address' => $this->address[$locale] ?? null,
            'social_handle' => $this->social_handle,
            'socials' => array_map(fn (array $social): array => [
                'platform' => $social['platform'],
                'icon' => self::PLATFORMS[$social['platform']],
                'url' => $social['url'],
            ], $this->socials),
            'links' => array_map(fn (array $link): array => [
                'label' => $link['label'][$locale],
                'url' => $this->localizedUrl($link['url'], $locale),
            ], $this->links),
        ];
    }

    private function localizedUrl(string $url, string $locale): string
    {
        if (preg_match('~^/(?:About|Donate|Podcast|Gallery|News|Programes|Pages|Fundraising)(?:[/?#]|$)~', $url) || $url === '/') {
            return '/'.$locale.($url === '/' ? '' : $url);
        }

        return $url;
    }
}
