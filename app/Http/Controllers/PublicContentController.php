<?php

namespace App\Http\Controllers;

use App\Models\ContentDocument;
use App\Models\Event;
use App\Models\News;
use App\Models\Page;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class PublicContentController extends Controller
{
    public function home(): Response
    {
        $events = Event::published()->with('media')->latest('published_verified_at')->limit(3)->get();

        return Inertia::render('web/Welcome', [
            'appName' => 'Youth Union',
            'events' => $this->cards($events, 'event.show'),
        ]);
    }

    public function events(): Response
    {
        return Inertia::render('web/programes', [
            'title' => 'Programmes',
            'items' => $this->cards(Event::published()->with('media')->latest('published_verified_at')->get(), 'event.show'),
        ]);
    }

    public function newsroom(): Response
    {
        return Inertia::render('web/programes', [
            'title' => 'News',
            'items' => $this->cards(News::published()->with('media')->latest('published_verified_at')->get(), 'news.show'),
        ]);
    }

    public function event(string $slug): Response
    {
        $event = Event::published()->with(['media', 'news' => fn ($query) => $query->published()->latest('published_verified_at')])
            ->where('slug', $slug)->firstOrFail();

        return $this->show($event, $event->news->map(fn (News $news): array => [
            'title' => $news->title,
            'url' => route('news.show', $news->slug, absolute: false),
        ])->all());
    }

    public function news(string $slug): Response
    {
        return $this->show(News::published()->with('media')->where('slug', $slug)->firstOrFail());
    }

    public function page(string $slug): Response
    {
        return $this->show(Page::published()->with('media')->where('slug', $slug)->firstOrFail());
    }

    public function about(): Response
    {
        return $this->pageWithFallback('about', 'web/About');
    }

    public function donate(): Response
    {
        return $this->pageWithFallback('donate', 'web/Donate');
    }

    private function pageWithFallback(string $slug, string $component): Response
    {
        $page = Page::published()->with('media')->where('slug', $slug)->first();

        return $page ? $this->show($page) : Inertia::render($component);
    }

    private function show(Event|News|Page $record, array $relatedNews = []): Response
    {
        return Inertia::render('web/program', [
            'content' => [
                'title' => $record->title,
                'excerpt' => $record->excerpt ?? null,
                'cover_url' => $this->coverUrl($record),
                'html' => ContentDocument::render($record),
                'gallery' => $record->getMedia('gallery')->map(fn (Media $media): array => [
                    'id' => $media->uuid,
                    'url' => route('content.media', $media->uuid, absolute: false),
                    'alt' => str_replace(['-', '_'], ' ', $media->name),
                ])->values()->all(),
                'related_news' => $relatedNews,
            ],
        ]);
    }

    private function cards(Collection $records, string $route): array
    {
        return $records->map(fn (Event|News $record): array => [
            'slug' => $record->slug,
            'title' => $record->title,
            'excerpt' => $record->excerpt ?? null,
            'cover_url' => $this->coverUrl($record),
            'url' => route($route, $record->slug, absolute: false),
        ])->all();
    }

    private function coverUrl(Event|News|Page $record): ?string
    {
        $cover = $record->getFirstMedia('cover');

        return $cover ? route('content.media', $cover->uuid, absolute: false) : null;
    }
}
