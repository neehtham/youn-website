<?php

use App\Models\Event;
use App\Models\GalleryAlbum;
use App\Models\News;
use App\Models\Page;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table): void {
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->string('location')->nullable();
        });

        Schema::table('news', function (Blueprint $table): void {
            $table->dateTime('highlight_ends_at')->nullable();
        });

        foreach (['events', 'news', 'pages'] as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->foreignId('cover_media_asset_id')->nullable()->constrained('media_assets')->restrictOnDelete();
            });
        }

        Schema::create('news_highlight', function (Blueprint $table): void {
            $table->unsignedTinyInteger('id')->primary();
            $table->foreignId('news_id')->nullable()->constrained('news')->nullOnDelete();
        });
        DB::table('news_highlight')->insert(['id' => 1]);

        Schema::create('news_gallery_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('news_id')->constrained('news')->cascadeOnDelete();
            $table->foreignId('media_asset_id')->nullable()->constrained()->restrictOnDelete();
            $table->uuid('legacy_media_uuid')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('alt_text');
            $table->text('caption')->nullable();
            $table->jsonTranslatable();
            $table->timestamps();
        });

        $this->legacyNewsMedia()->eachById(function (object $media): void {
            $properties = json_decode($media->custom_properties ?? '{}', true, flags: JSON_THROW_ON_ERROR) ?: [];
            if ($properties['draft_removed'] ?? false) {
                return;
            }

            DB::table('news_gallery_items')->insert([
                'news_id' => $media->model_id,
                'legacy_media_uuid' => $media->uuid,
                'sort_order' => $media->order_column ?? 0,
                'alt_text' => $media->name,
                'lang' => 'en',
                'translations' => json_encode(['dv' => ['alt_text' => $properties['alt_dv'] ?? null]], JSON_THROW_ON_ERROR),
                'created_at' => $media->created_at,
                'updated_at' => $media->updated_at,
            ]);

            $properties['managed_news_gallery'] = true;
            DB::table('media')->where('id', $media->id)->update(['custom_properties' => json_encode($properties, JSON_THROW_ON_ERROR)]);
        });

        Schema::create('gallery_albums', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->date('album_date')->nullable();
            $table->foreignId('cover_media_asset_id')->nullable()->constrained('media_assets')->restrictOnDelete();
            $table->boolean('feedback_enabled')->default(false);
            $table->jsonTranslatable();
            $table->timestamp('published_at')->nullable()->index();
            $table->json('published_snapshot')->nullable();
            $table->boolean('has_pending_changes')->default(false);
            $table->timestamps();
        });

        Schema::create('gallery_album_media_asset', function (Blueprint $table): void {
            $table->foreignId('gallery_album_id')->constrained()->cascadeOnDelete();
            $table->foreignId('media_asset_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('sort_order');
            $table->primary(['gallery_album_id', 'media_asset_id']);
        });
    }

    private function legacyNewsMedia(): Builder
    {
        return DB::table('media')->whereIn('model_type', [News::class, 'news'])
            ->where('collection_name', 'gallery')->whereNotNull('uuid')
            ->whereIn('model_id', DB::table('news')->select('id'));
    }

    public function down(): void
    {
        $this->legacyNewsMedia()->eachById(function (object $media): void {
            $properties = json_decode($media->custom_properties ?? '{}', true, flags: JSON_THROW_ON_ERROR) ?: [];
            if (! empty($properties['managed_news_gallery'])) {
                unset($properties['managed_news_gallery']);
                DB::table('media')->where('id', $media->id)->update(['custom_properties' => json_encode((object) $properties, JSON_THROW_ON_ERROR)]);
            }
        });

        foreach (['gallery_album_media_asset', 'gallery_albums', 'news_gallery_items', 'news_highlight'] as $table) {
            Schema::dropIfExists($table);
        }

        foreach (['events', 'news', 'pages'] as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->dropConstrainedForeignId('cover_media_asset_id');
            });
        }

        Schema::table('events', fn (Blueprint $table) => $table->dropColumn('starts_at', 'ends_at', 'location'));
        Schema::table('news', fn (Blueprint $table) => $table->dropColumn('highlight_ends_at'));

        DB::table('media_asset_usages')->whereIn('usable_type', [
            'events', Event::class, News::class, Page::class, GalleryAlbum::class,
        ])->delete();
    }
};
