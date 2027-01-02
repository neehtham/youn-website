<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventDonationOpportunity;
use App\Models\FundraisingCampaign;
use App\Models\GalleryAlbum;
use App\Models\MediaAsset;
use App\Models\News;
use App\Models\Page;
use App\Models\PodcastEpisode;
use App\Settings\WebsiteSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ContentMediaController extends Controller
{
    public function logo(WebsiteSettings $settings, string $filename): StreamedResponse
    {
        $path = 'site-logos/'.$filename;
        $disk = Storage::disk('local');
        abort_unless($settings->logo === $path && $disk->exists($path), 404);
        $type = $disk->mimeType($path);
        abort_unless(in_array($type, WebsiteSettings::LOGO_TYPES, true), 404);

        return $disk->response($path, $filename, [
            'Content-Type' => $type,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function asset(Request $request, string $uuid): StreamedResponse
    {
        $asset = MediaAsset::where('uuid', $uuid)->firstOrFail();
        abort_unless($request->user()?->canEditContent() || $asset->usages()->where('state', 'published')
            ->whereHasMorph('usable', [Event::class, EventDonationOpportunity::class, FundraisingCampaign::class, GalleryAlbum::class, News::class, Page::class, PodcastEpisode::class],
                fn ($query, string $type) => $query->published()->when($type === EventDonationOpportunity::class,
                    fn ($query) => $query->whereHas('event', fn ($event) => $event->withoutTrashed()->published())))
            ->exists(), 404);

        return $this->stream($asset->getFirstMedia('asset') ?? abort(404));
    }

    public function __invoke(Request $request, string $uuid): StreamedResponse
    {
        $media = Media::query()->where('uuid', $uuid)->firstOrFail();
        $record = $media->model;

        abort_unless($record instanceof Event || $record instanceof News || $record instanceof Page || $record instanceof FundraisingCampaign, 404);

        if (! $request->user()?->canEditContent()) {
            abort_unless($record->isPublished() && $this->isAttached($media, $record), 404);
        }

        return $this->stream($media);
    }

    private function stream(Media $media): StreamedResponse
    {
        abort_unless(in_array($media->mime_type, config('filament-editorjs.image_mime_types'), true), 404);
        $disk = Storage::disk($media->disk);
        $path = $media->getPathRelativeToRoot();
        abort_unless($disk->exists($path), 404);

        return $disk->response($path, $media->file_name, [
            'Content-Type' => $media->mime_type,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function isAttached(Media $media, Event|News|Page|FundraisingCampaign $record): bool
    {
        $snapshot = $record->published_snapshot;
        if ($media->uuid === ($snapshot['cover'] ?? null) || in_array($media->uuid, array_column($snapshot['gallery'] ?? [], 'id'), true)) {
            return true;
        }

        foreach ($snapshot['locales'] as $locale) {
            $document = $record instanceof FundraisingCampaign ? $locale['description'] : $locale['content'];
            foreach ($document['blocks'] ?? [] as $block) {
                if ($block['type'] === 'image' && (string) data_get($block, 'data.file.media_id') === (string) $media->id) {
                    return $media->collection_name === $record->editorjsMediaCollectionName();
                }
            }
        }

        return false;
    }
}
