<?php

namespace App\Http\Controllers;

use App\Models\ContentDocument;
use App\Models\Event;
use App\Models\MediaAsset;
use App\Models\News;
use App\Models\Page;
use App\Models\PodcastEpisode;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class GalleryController extends Controller
{
    public function __invoke(): Response
    {
        $locale = app()->getLocale();
        $photos = collect();

        foreach (['news' => News::class, 'event' => Event::class, 'page' => Page::class] as $category => $model) {
            $records = $model::published($locale)->with('media')->latest('published_at')->latest('id')
                ->get(['id', 'slug', 'published_snapshot']);

            foreach ($records as $record) {
                $snapshot = $record->published_snapshot;
                $copy = $snapshot['locales'][$locale];
                $href = route("localized.{$category}.show", [$locale, $record->slug], absolute: false);
                $attachments = $record->media->keyBy('uuid');

                foreach ($snapshot['gallery'] as $image) {
                    $this->add($photos, $attachments->get($image['id']), $category, $href, $copy['title'], $image['alt'][$locale] ?? null);
                }

                $this->add($photos, $attachments->get($snapshot['cover']), $category, $href, $copy['title']);

                $document = ContentDocument::editorState($copy['content'], $record);
                foreach ($document['blocks'] as $block) {
                    if ($block['type'] !== 'image' || ! ($url = $block['data']['file']['url'])) {
                        continue;
                    }

                    $media = $record->media->find($block['data']['file']['media_id'] ?? null);
                    $this->add($photos, $media, $category, $href, $copy['title'], strip_tags($block['data']['caption'] ?? ''), $url);
                }
            }
        }

        $episodes = PodcastEpisode::published($locale)->orderByRaw('COALESCE(source_released_at, published_at) DESC')
            ->latest('id')->get(['slug', 'published_snapshot']);
        $assets = MediaAsset::with('media')->whereIn('uuid', $episodes->pluck('published_snapshot.cover'))
            ->whereHas('usages', fn ($query) => $query->where('state', 'published'))
            ->get()->keyBy('uuid');

        foreach ($episodes as $episode) {
            $snapshot = $episode->published_snapshot;
            $cover = $assets->get($snapshot['cover'])?->getFirstMedia('asset');
            if ($cover) {
                $copy = $snapshot['locales'][$locale];
                $href = route('localized.podcast.show', [$locale, $episode->slug], absolute: false);
                $this->add($photos, $cover, 'podcast', $href, $copy['title'], $copy['alt_text'], route('media.asset', $snapshot['cover'], absolute: false));
            }
        }

        return Inertia::render('web/Gallery', [
            'alternateUrl' => route('localized.gallery.index', $locale === 'en' ? 'dv' : 'en', absolute: false),
            'images' => $this->groupPhotos($photos),
        ]);
    }

    private function add(Collection $photos, ?Media $media, string $category, string $href, string $title, ?string $alt = null, ?string $url = null): void
    {
        if (! $media && ! $url) {
            return;
        }

        $url ??= route('content.media', $media->uuid, absolute: false);
        $alt = trim($alt ?? '') ?: $title;
        $photos->push(['media' => $media, 'source' => compact('url', 'category', 'href', 'title', 'alt')]);
    }

    private function groupPhotos(Collection $photos): Collection
    {
        // Separate uploads of the same photo can have different UUIDs. Only read files with matching sizes.
        $sizes = $photos->unique('source.url')->pluck('media.size')->filter()->countBy();

        return $photos->filter(fn (array $photo) => ! $photo['media'] || is_file($photo['media']->getPath()))
            ->groupBy(function (array $photo) use ($sizes): string {
                $media = $photo['media'];

                return $media && $sizes->get($media->size) > 1
                    ? hash_file('sha256', $media->getPath())
                    : $photo['source']['url'];
            })
            ->map(fn (Collection $group) => $group->pluck('source')->unique('href')->values())
            ->values();
    }
}
