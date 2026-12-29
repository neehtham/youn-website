<?php

namespace App\Http\Controllers;

use App\Models\ContentDocument;
use App\Models\Event;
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
        ]);
    }

    private function images(News|Event $record, array $copy, string $locale): Collection
    {
        $images = collect();
        $gallery = $record->getMedia('gallery')->keyBy('uuid');

        foreach ($record->published_snapshot['gallery'] as $image) {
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
                    'alt' => trim(strip_tags($block['data']['caption'] ?? '')) ?: $copy['title'],
                ]);
            }
        }

        return $images->unique('url')->values();
    }
}
