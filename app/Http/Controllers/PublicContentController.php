<?php

namespace App\Http\Controllers;

use App\Models\ContentDocument;
use App\Models\Event;
use App\Models\EventDonationOpportunity;
use App\Models\FeedbackSource;
use App\Models\MediaAsset;
use App\Models\News;
use App\Models\Page;
use App\Settings\AboutSettings;
use App\Settings\DonationSettings;
use App\Settings\GeneralSettings;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class PublicContentController extends Controller
{
    public function home(): Response
    {
        return Inertia::render('web/Welcome', [
            'appName' => 'Youth Union',
            'highlight' => $this->highlight(),
            'news' => $this->cards(News::published(app()->getLocale())->latest('published_at')->limit(3)->get(), 'news.show'),
            'events' => $this->cards(Event::published(app()->getLocale())->latest('published_at')->limit(3)->get(), 'event.show'),
            'alternateUrl' => $this->alternateListing('home'),
        ]);
    }

    public function events(): Response
    {
        $records = Event::published(app()->getLocale())->latest('published_at')->get();
        $now = now()->getTimestamp();
        $dates = $records->mapWithKeys(fn (Event $event): array => [
            $event->getKey() => filled($event->published_snapshot['starts_at'] ?? null)
                ? Carbon::parse($event->published_snapshot['starts_at'])->getTimestamp()
                : null,
        ]);
        $dated = $records->filter(fn (Event $event): bool => $dates[$event->getKey()] !== null);

        return Inertia::render('web/programes', [
            'title' => app()->isLocale('dv') ? 'ޕްރޮގްރާމްތައް' : 'Programmes',
            'alternateUrl' => $this->alternateListing('event.index'),
            'upcoming' => $this->cards($dated->filter(fn (Event $event): bool => $dates[$event->id] >= $now)
                ->sortBy(fn (Event $event): int => $dates[$event->id])->values(), 'event.show'),
            'past' => $this->cards($dated->filter(fn (Event $event): bool => $dates[$event->id] < $now)
                ->sortByDesc(fn (Event $event): int => $dates[$event->id])->values(), 'event.show'),
            'items' => $this->cards($records->filter(fn (Event $event): bool => $dates[$event->id] === null)->values(), 'event.show'),
        ]);
    }

    public function newsroom(): Response
    {
        return Inertia::render('web/programes', [
            'isNews' => true,
            'highlight' => $this->highlight(),
            'title' => app()->isLocale('dv') ? 'ޚަބަރު' : 'News',
            'alternateUrl' => $this->alternateListing('news.index'),
            'items' => $this->cards(News::published(app()->getLocale())->latest('published_at')->get(), 'news.show'),
        ]);
    }

    public function event(): Response
    {
        $event = Event::published(app()->getLocale())->with('media')->where('slug', request()->route('slug'))->firstOrFail();
        $news = News::published(app()->getLocale())->where('published_snapshot->event_id', $event->id)
            ->latest('published_at')->get();

        $locale = app()->getLocale();
        $opportunities = $event->donationOpportunities()->published($locale)->latest('published_at')->get()
            ->map(fn (EventDonationOpportunity $opportunity): array => $opportunity->setRelation('event', $event)
                ->publicDetails($opportunity->published_snapshot, $locale));

        return $this->show($event, $event->published_snapshot, $this->cards($news, 'news.show'))
            ->with('donationOpportunities', $opportunities);
    }

    public function news(): Response
    {
        $news = News::published(app()->getLocale())->with('media')->where('slug', request()->route('slug'))->firstOrFail();

        return $this->show($news, $news->published_snapshot);
    }

    public function page(): Response
    {
        $page = Page::published(app()->getLocale())->with('media')->where('slug', request()->route('slug'))->firstOrFail();

        return $this->show($page, $page->published_snapshot);
    }

    public function about(): Response
    {
        $settings = app(AboutSettings::class);
        if ($settings->use_published_page && ($page = $this->publishedPage('about'))) {
            return $this->show($page, $page->published_snapshot);
        }

        return Inertia::render('web/About', [
            'about' => $settings->publicDetails(app()->getLocale()),
            'alternateUrl' => $this->alternateListing('about'),
        ]);
    }

    public function donate(): Response
    {
        $page = $this->publishedPage('donate');
        $response = $page ? $this->show($page, $page->published_snapshot) : Inertia::render('web/Donate', [
            'alternateUrl' => $this->alternateListing('donate'),
        ]);

        return $response->with([
            'donation' => app(DonationSettings::class)->publicDetails(app()->getLocale()),
            'inquiryUrl' => request()->route('locale')
                ? route('localized.inquiries.store', app()->getLocale(), absolute: false)
                : route('inquiries.store', absolute: false),
            'inquiryReceived' => session('inquiryReceived'),
        ]);
    }

    public function preview(string $type, int $id): Response
    {
        abort_unless(request()->user()?->canEditContent(), 403);

        $model = match ($type) {
            'events' => Event::class, 'news' => News::class, 'pages' => Page::class, default => abort(404),
        };
        $record = $model::with('media')->findOrFail($id);

        return $this->show($record, $record->draftSnapshot(), preview: true);
    }

    private function publishedPage(string $slug): ?Page
    {
        return Page::published(app()->getLocale())->with('media')->where('slug', $slug)->first();
    }

    private function show(Event|News|Page $record, array $snapshot, array $relatedNews = [], bool $preview = false): Response
    {
        $locale = app()->getLocale();
        $copy = $snapshot['locales'][$locale];
        $otherLocale = $locale === 'en' ? 'dv' : 'en';
        $route = request()->route()->getName();
        $alternate = $preview || (! request()->routeIs('donate', 'localized.donate', 'about', 'localized.about') && blank(data_get($snapshot, "locales.{$otherLocale}.title")))
            ? null
            : route('localized.'.str_replace('localized.', '', $route),
                ['locale' => $otherLocale, ...Arr::only(request()->route()->parameters(), ['slug'])], absolute: false);

        $event = $record instanceof News && ! empty($snapshot['event_id'])
            ? Event::published($locale)->find($snapshot['event_id'])
            : null;

        return Inertia::render('web/program', [
            'alternateUrl' => $alternate,
            'preview' => $preview,
            'feedbackUrl' => $preview ? null : FeedbackSource::formUrl(request(), $record),
            'content' => [
                'title' => $copy['title'],
                'published_at' => $record instanceof News && ! $preview ? $record->published_at?->setTimezone(app(GeneralSettings::class)->timezone)->toIso8601String() : null,
                'related_event' => $event ? [
                    'title' => $event->published_snapshot['locales'][$locale]['title'],
                    'url' => $this->contentUrl('event.show', $event->slug),
                ] : null,
                'excerpt' => $copy['excerpt'],
                'cover_url' => $this->coverUrl($snapshot),
                'cover_alt' => $snapshot['cover_asset']['alt'][$locale] ?? '',
                'starts_at' => $this->siteDate($snapshot['starts_at'] ?? null),
                'ends_at' => $this->siteDate($snapshot['ends_at'] ?? null),
                'location' => $copy['location'] ?? null,
                'html' => ContentDocument::render($record, $copy['content']),
                'gallery' => array_map(fn (array $image): array => [
                    'id' => $image['id'],
                    'url' => isset($image['asset_uuid']) ? MediaAsset::deliveryUrl($image['asset_uuid']) : $this->mediaUrl($image['id']),
                    'caption' => $image['caption'][$locale] ?? null,
                    'alt' => $image['alt'][$locale] ?? '',
                ], $snapshot['gallery']),
                'related_news' => $relatedNews,
            ],
        ]);
    }

    private function cards(Collection $records, string $route): array
    {
        $locale = app()->getLocale();

        return $records->map(fn (Event|News $record): array => [
            'slug' => $record->slug,
            'published_at' => $record->published_at?->setTimezone(app(GeneralSettings::class)->timezone)->toIso8601String(),
            'title' => $record->published_snapshot['locales'][$locale]['title'],
            'excerpt' => $record->published_snapshot['locales'][$locale]['excerpt'],
            'cover_url' => $this->coverUrl($record->published_snapshot),
            'cover_alt' => $record->published_snapshot['cover_asset']['alt'][$locale] ?? '',
            'starts_at' => $this->siteDate($record->published_snapshot['starts_at'] ?? null),
            'location' => $record->published_snapshot['locales'][$locale]['location'] ?? null,
            'url' => $this->contentUrl($route, $record->slug),
        ])->all();
    }

    private function highlight(): ?array
    {
        $story = News::activeHighlight(app()->getLocale());
        if (! $story) {
            return null;
        }

        return [
            ...$this->cards(collect([$story]), 'news.show')[0],
            'ends_at' => $this->siteDate($story->published_snapshot['highlight_ends_at']),
        ];
    }

    private function siteDate(?string $date): ?string
    {
        return $date === null ? null : Carbon::parse($date)->setTimezone(app(GeneralSettings::class)->timezone)->toIso8601String();
    }

    private function coverUrl(array $snapshot): ?string
    {
        return isset($snapshot['cover_asset']['uuid'])
            ? MediaAsset::deliveryUrl($snapshot['cover_asset']['uuid'])
            : $this->mediaUrl($snapshot['cover'] ?? null);
    }

    private function contentUrl(string $route, string $slug): string
    {
        return request()->route('locale') !== null
            ? route('localized.'.$route, ['locale' => app()->getLocale(), 'slug' => $slug], absolute: false)
            : route($route, ['slug' => $slug], absolute: false);
    }

    private function alternateListing(string $route): string
    {
        return route('localized.'.$route, ['locale' => app()->isLocale('dv') ? 'en' : 'dv'], absolute: false);
    }

    private function mediaUrl(?string $uuid): ?string
    {
        return $uuid ? route('content.media', $uuid, absolute: false) : null;
    }
}
