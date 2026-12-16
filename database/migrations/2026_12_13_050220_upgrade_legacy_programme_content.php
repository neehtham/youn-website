<?php

use App\Models\Event;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('events', 'paragraph1')) {
            return;
        }

        if (! Schema::hasColumn('events', 'content')) {
            Schema::table('events', function (Blueprint $table): void {
                $table->json('content')->nullable();
                $table->timestamp('published_verified_at')->nullable();
                $table->text('excerpt')->nullable()->change();

                foreach (['paragraph1', 'paragraph2'] as $column) {
                    $table->longText($column)->nullable()->change();
                }
                foreach (['coverPhoto', 'Photo1', 'Photo2'] as $column) {
                    $table->string($column)->nullable()->change();
                }
            });
        }

        $legacyEvent = new class extends Model implements HasMedia
        {
            use InteractsWithMedia;

            protected $table = 'events';

            protected $fillable = ['content', 'published_verified_at'];

            protected $casts = ['content' => 'array'];

            public function getMorphClass(): string
            {
                return 'events';
            }
        };

        $legacyEvent->newQuery()->whereNull('content')->eachById(function (Model&HasMedia $event): void {
            $legacy = Schema::hasTable('legacy_event_media')
                ? DB::table('legacy_event_media')->whereIn('mediable_type', ['events', Event::class])
                    ->where('mediable_id', $event->id)->orderBy('id')->get()->groupBy('collection')
                : collect();

            $cover = $legacy->get('coverPhoto', collect())->last()?->path ?? $event->coverPhoto;
            if (filled($cover)) {
                $this->copyImage($event, $cover, 'cover', $event->title);
            }

            $blocks = [];
            foreach (['paragraph1' => 'Photo1', 'paragraph2' => 'Photo2'] as $field => $photo) {
                if (filled($event->{$field})) {
                    $blocks[] = ['type' => 'paragraph', 'data' => ['text' => nl2br(e($event->{$field}), false)]];
                }

                $path = $legacy->get($photo, collect())->last()?->path ?? $event->{$photo};
                if (filled($path) && ($image = $this->copyImage($event, $path, 'content_images', ''))) {
                    $blocks[] = ['type' => 'image', 'data' => [
                        'file' => ['media_id' => $image->id], 'caption' => '',
                    ]];
                }
            }

            foreach ($legacy->get('gallery', collect()) as $gallery) {
                $this->copyImage($event, $gallery->path, 'gallery', $gallery->name);
            }

            $event->update([
                'content' => ['blocks' => $blocks],
                'published_verified_at' => $event->created_at ?? now(),
            ]);
        });
    }

    private function copyImage(Model&HasMedia $event, string $path, string $collection, string $name): ?Media
    {
        $copied = $event->media()->where('collection_name', $collection)
            ->where('custom_properties->legacy_path', $path)->first();

        if ($copied) {
            return $copied;
        }

        if (! preg_match('~\A[\w .-]+(?:/[\w .-]+)*\z~u', $path) || preg_match('~(?:^|/)\.{1,2}(?:/|$)~', $path)) {
            return null;
        }

        $disk = Storage::disk('public');
        $source = $disk->exists($path) ? $disk->path($path) : public_path($path);
        if (! is_file($source) || ! in_array(mime_content_type($source), config('filament-editorjs.image_mime_types'), true)) {
            return null;
        }

        return $event->addMedia($source)->preservingOriginal()
            ->usingName($name ?: pathinfo($path, PATHINFO_FILENAME))
            ->withCustomProperties(['legacy_path' => $path])->toMediaCollection($collection, 'local');
    }

    public function down(): void
    {
        if (Schema::hasColumn('events', 'paragraph1')) {
            throw new RuntimeException('Restore the pre-upgrade database and storage backup to roll back the legacy programme migration.');
        }
    }
};
