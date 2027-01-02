<?php

namespace App\Http\Controllers;

use App\Models\ContentDocument;
use App\Models\FeedbackSource;
use App\Models\MediaAsset;
use App\Models\Page;
use App\Models\PodcastEpisode;
use App\Settings\GeneralSettings;
use Inertia\Inertia;
use Inertia\Response;

class PodcastController extends Controller
{
    public function index(): Response
    {
        $locale = app()->getLocale();
        $page = Page::published($locale)->where('slug', 'podcast')->with('media')->first();
        $intro = $page?->published_snapshot;
        $episodes = PodcastEpisode::published($locale)
            ->orderByRaw('COALESCE(source_released_at, published_at) DESC')->latest('id')->get()
            ->map(fn (PodcastEpisode $episode) => $this->episode($episode))
            ->sortBy('is_sample')->values();

        return Inertia::render('web/Podcast', [
            'alternateUrl' => route('localized.podcast.index', $locale === 'en' ? 'dv' : 'en', absolute: false),
            'intro' => $page ? [
                'title' => $intro['locales'][$locale]['title'],
                'html' => ContentDocument::render($page, $intro['locales'][$locale]['content']),
                'cover_url' => isset($intro['cover_asset']['uuid']) ? MediaAsset::deliveryUrl($intro['cover_asset']['uuid'])
                    : ($intro['cover'] ? route('content.media', $intro['cover'], absolute: false) : null),
                'cover_alt' => $intro['cover_asset']['alt'][$locale] ?? '',
                'gallery' => array_map(fn (array $image): array => [
                    'id' => $image['id'],
                    'url' => route('content.media', $image['id'], absolute: false),
                    'alt' => $image['alt'][$locale] ?? '',
                ], $intro['gallery']),
            ] : null,
            'episodes' => $episodes,
        ]);
    }

    public function show(): Response
    {
        $episode = PodcastEpisode::published(app()->getLocale())->where('slug', request()->route('slug'))->firstOrFail();

        return $this->detail($episode);
    }

    public function preview(int $id): Response
    {
        abort_unless(request()->user()?->canEditContent(), 403);

        return $this->detail(PodcastEpisode::findOrFail($id), preview: true);
    }

    private function detail(PodcastEpisode $episode, bool $preview = false): Response
    {
        $locale = app()->getLocale();

        return Inertia::render('web/Podcast', [
            'alternateUrl' => $preview ? null : route('localized.podcast.show', [$locale === 'en' ? 'dv' : 'en', $episode->slug], absolute: false),
            'indexUrl' => route('localized.podcast.index', $locale, absolute: false),
            'preview' => $preview,
            'feedbackUrl' => $preview ? null : FeedbackSource::formUrl(request(), $episode),
            'episodes' => [$this->episode($episode, $preview)],
        ]);
    }

    private function episode(PodcastEpisode $episode, bool $preview = false): array
    {
        $snapshot = $preview ? $episode->draftSnapshot() : $episode->published_snapshot;

        return [
            ...$snapshot['locales'][app()->getLocale()],
            'url' => route('localized.podcast.show', [app()->getLocale(), $episode->slug], absolute: false),
            'published_at' => $preview ? null : $episode->published_at->setTimezone(app(GeneralSettings::class)->timezone)->toIso8601String(),
            'released_at' => $preview ? null : $episode->source_released_at?->setTimezone(app(GeneralSettings::class)->timezone)->toIso8601String(),
            'is_sample' => str_starts_with($snapshot['youtube_url'], 'https://www.youtube.com/results?')
                && str_starts_with($snapshot['spotify_url'], 'https://open.spotify.com/search/'),
            'cover_url' => $snapshot['cover'] ? route('media.asset', $snapshot['cover'], absolute: false) : null,
            'youtube_url' => $snapshot['youtube_url'],
            'spotify_url' => $snapshot['spotify_url'],
            'feedback_enabled' => $snapshot['feedback_enabled'],
        ];
    }
}
