<?php

namespace App\Http\Controllers;

use App\Models\ContentDocument;
use App\Models\Event;
use App\Models\FeedbackSource;
use App\Models\GalleryAlbum;
use App\Models\MediaAsset;
use App\Models\News;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class GalleryController extends Controller
{
    public function __invoke(): Response
    {
        $locale = app()->getLocale();
        $records = collect();

        foreach ([News::class, Event::class] as $model) {
            $records = $records->concat($model::published($locale)
                ->with(['media' => fn ($query) => $query->where('collection_name', '!=', 'cover')])
                ->get(['id', 'slug', 'published_at', 'published_snapshot']));
        }

        $albums = $records->sortByDesc('published_at')->map(function (News|Event $record) use ($locale): array {
            $category = $record instanceof News ? 'news' : 'event';
            $copy = $record->published_snapshot['locales'][$locale];

            return [
                'category' => $category,
                'title' => $copy['title'],
                'href' => route("localized.{$category}.show", [$locale, $record->slug], absolute: false),
                'images' => $this->images($record, $copy, $locale),
            ];
        })->reject(fn (array $album) => $album['images']->isEmpty())->values();

        return Inertia::render('web/Gallery', [
            'alternateUrl' => route('localized.gallery.index', $locale === 'en' ? 'dv' : 'en', absolute: false),
            'albums' => $albums,
            'curated' => GalleryAlbum::published($locale)->latest('id')->get()
                ->sortByDesc('published_snapshot.album_date')->values()
                ->map(fn (GalleryAlbum $album): array => $this->album($album, $album->published_snapshot, summary: true)),
        ]);
    }

    public function show(): Response
    {
        $album = GalleryAlbum::published(app()->getLocale())->where('slug', request()->route('slug'))->firstOrFail();

        return $this->detail($album, $album->published_snapshot);
    }

    public function preview(int $id): Response
    {
        abort_unless(request()->user()?->canEditContent(), 403);
        $album = GalleryAlbum::findOrFail($id);

        return $this->detail($album, $album->draftSnapshot(), preview: true);
    }

    private function detail(GalleryAlbum $album, array $snapshot, bool $preview = false): Response
    {
        $locale = app()->getLocale();

        return Inertia::render('web/GalleryAlbum', [
            'alternateUrl' => $preview ? null : route('localized.gallery.show', [$locale === 'en' ? 'dv' : 'en', $album->slug], absolute: false),
            'feedbackUrl' => $preview ? null : FeedbackSource::formUrl(request(), $album),
            'indexUrl' => route('localized.gallery.index', $locale, absolute: false),
            'preview' => $preview,
            'album' => $this->album($album, $snapshot),
        ]);
    }

    private function album(GalleryAlbum $album, array $snapshot, bool $summary = false): array
    {
        $locale = app()->getLocale();
        $image = fn (array $image): array => [
            'url' => MediaAsset::deliveryUrl($image['uuid']),
            'alt' => $image['alt'][$locale] ?? '',
            'caption' => $image['caption'][$locale] ?? null,
        ];

        return [
            'title' => $snapshot['locales'][$locale]['title'],
            'description' => $snapshot['locales'][$locale]['description'],
            'date' => $snapshot['album_date'],
            'href' => route('localized.gallery.show', [$locale, $album->slug], absolute: false),
            'cover' => $snapshot['cover'] ? $image($snapshot['cover']) : null,
            ...($summary ? [] : ['images' => array_map($image, $snapshot['images'])]),
        ];
    }

    private function images(News|Event $record, array $copy, string $locale): Collection
    {
        $images = collect();
        $gallery = $record->getMedia('gallery')->keyBy('uuid');

        foreach ($record->published_snapshot['gallery'] as $image) {
            if (isset($image['asset_uuid'])) {
                $images->push([
                    'url' => MediaAsset::deliveryUrl($image['asset_uuid']),
                    'alt' => $image['alt'][$locale] ?? '',
                    'caption' => $image['caption'][$locale] ?? null,
                ]);

                continue;
            }
            $media = $gallery->get($image['id']);
            if ($media && is_file($media->getPath())) {
                $images->push([
                    'url' => route('content.media', $media->uuid, absolute: false),
                    'alt' => trim($image['alt'][$locale] ?? '') ?: $copy['title'],
                ]);
            }
        }

        $document = ContentDocument::editorState($copy['content'], $record);
        $inline = $record->getMedia($record->editorjsMediaCollectionName())->keyBy('id');
        foreach ($document['blocks'] as $block) {
            if ($block['type'] !== 'image') {
                continue;
            }

            $file = $block['data']['file'];
            $media = $inline->get($file['media_id'] ?? null);
            if ($file['url'] && (! $media || is_file($media->getPath()))) {
                $images->push([
                    'url' => $file['url'],
                    'alt' => trim(strip_tags($block['data']['alt'] ?? $block['data']['caption'] ?? '')) ?: $copy['title'],
                    'caption' => isset($file['asset_uuid']) ? ($block['data']['caption'] ?? null) : null,
                ]);
            }
        }

        return $images->unique('url')->values();
    }
}
