<?php

namespace App\Models;

use App\Settings\GeneralSettings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class FeedbackSource
{
    private const SECTIONS = [
        'home' => 'home', 'about' => 'about', 'news' => 'news.index',
        'events' => 'event.index', 'podcast' => 'podcast.index',
        'donate' => 'donate', 'gallery' => 'gallery.index', 'fundraising' => 'fundraising.index',
    ];

    private const ITEMS = [
        'news' => [News::class, 'news.show'],
        'events' => [Event::class, 'event.show'],
        'podcast' => [PodcastEpisode::class, 'podcast.show'],
        'pages' => [Page::class, 'page.show'],
        'gallery' => [GalleryAlbum::class, 'gallery.show'],
        'fundraising' => [FundraisingCampaign::class, 'fundraising.show'],
    ];

    public static function formUrl(Request $request, ?Model $item = null): ?string
    {
        $route = str_replace('localized.', '', $request->route()->getName() ?? '');
        $section = array_search($route, self::SECTIONS, true);
        if ($section !== false) {
            return self::sectionEnabled($section) ? self::url('feedback.store', ['section' => $section]) : null;
        }

        foreach (self::ITEMS as $key => [$model, $detailRoute]) {
            if ($route === $detailRoute && $item instanceof $model && self::itemEnabled($item)) {
                return self::url('feedback.store', ['section' => $key, 'slug' => $item->slug]);
            }
        }

        return null;
    }

    public static function submission(string $section, ?string $slug): FeedbackSubmission
    {
        $feedback = new FeedbackSubmission;
        $feedback->section_key = $section;

        if ($slug === null) {
            abort_unless(isset(self::SECTIONS[$section]) && self::sectionEnabled($section), 404);
            $feedback->source_url = self::url(self::SECTIONS[$section]);
        } else {
            abort_unless(isset(self::ITEMS[$section]), 404);
            [$model, $route] = self::ITEMS[$section];
            $item = $model::published(app()->getLocale())->where('slug', $slug)->firstOrFail();
            abort_unless(self::itemEnabled($item), 404);
            $feedback->feedbackable()->associate($item);
            $feedback->source_url = self::url($route, ['slug' => $item->slug]);
        }

        return $feedback;
    }

    private static function sectionEnabled(string $key): bool
    {
        return app(GeneralSettings::class)->feedback_enabled_sections[$key] ?? false;
    }

    private static function itemEnabled(Model $item): bool
    {
        return $item->published_snapshot['feedback_enabled'] ?? false;
    }

    private static function url(string $name, array $parameters = []): string
    {
        if ($locale = request()->route('locale')) {
            $name = 'localized.'.$name;
            $parameters['locale'] = $locale;
        }

        return route($name, $parameters, absolute: false);
    }
}
