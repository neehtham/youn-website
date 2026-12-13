<?php

namespace App\Http\Controllers;

use App\Models\ContentDocument;
use App\Models\Event;
use App\Models\News;
use App\Models\Page;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ContentMediaController extends Controller
{
    public function __invoke(Request $request, string $uuid): StreamedResponse
    {
        $media = Media::query()->where('uuid', $uuid)->firstOrFail();
        $record = $media->model;

        abort_unless($record instanceof Event || $record instanceof News || $record instanceof Page, 404);
        abort_unless(in_array($media->mime_type, config('filament-editorjs.image_mime_types'), true), 404);

        if (! $request->user()?->is_content_admin) {
            abort_unless($record->isPublished() && $this->isAttached($media, $record), 404);
        }

        $disk = Storage::disk($media->disk);
        $path = $media->getPathRelativeToRoot();
        abort_unless($disk->exists($path), 404);

        return $disk->response($path, $media->file_name, [
            'Content-Type' => $media->mime_type,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function isAttached(Media $media, Event|News|Page $record): bool
    {
        if (in_array($media->collection_name, ['cover', 'gallery'], true)) {
            return true;
        }

        return $media->collection_name === $record->editorjsMediaCollectionName()
            && collect(ContentDocument::normalize($record->content)['blocks'])->contains(
                fn (array $block): bool => $block['type'] === 'image'
                    && (string) data_get($block, 'data.file.media_id') === (string) $media->id,
            );
    }
}
