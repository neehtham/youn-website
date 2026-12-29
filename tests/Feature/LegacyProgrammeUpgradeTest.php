<?php

use App\Models\ContentDocument;
use App\Models\Event;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

test('an existing master database can upgrade programmes and media in place', function () {
    Storage::fake('public');
    Storage::fake('local');
    config(['database.connections.legacy' => ['driver' => 'sqlite', 'database' => ':memory:', 'foreign_key_constraints' => true]]);
    $previous = DB::getDefaultConnection();
    DB::setDefaultConnection('legacy');
    Schema::clearResolvedInstance('db.schema');

    try {
        Schema::create('events', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('excerpt');
            $table->longText('paragraph1');
            $table->longText('paragraph2');
            $table->string('coverPhoto');
            $table->string('Photo1');
            $table->string('Photo2');
            $table->timestamps();
        });

        Schema::create('media', function (Blueprint $table): void {
            $table->id();
            $table->morphs('mediable');
            $table->string('collection');
            $table->string('name');
            $table->string('path');
        });

        DB::table('events')->insert([
            'id' => 41, 'title' => 'Original programme', 'slug' => 'original-programme', 'excerpt' => 'Existing summary.',
            'paragraph1' => "Existing text.\nSecond line.", 'paragraph2' => 'More text.',
            'coverPhoto' => 'photos/cover.jpg', 'Photo1' => 'photos/inline.jpg', 'Photo2' => 'photos/missing.jpg',
            'created_at' => now()->subYear(),
        ]);
        DB::table('media')->insert([
            'mediable_type' => 'events', 'mediable_id' => 41, 'collection' => 'gallery',
            'name' => 'Group photograph', 'path' => 'photos/gallery.jpg',
        ]);

        $photo = file_get_contents(public_path('images/program_images/String1.jpg'));
        foreach (['cover', 'inline', 'gallery'] as $image) {
            Storage::disk('public')->put("photos/{$image}.jpg", $photo);
        }

        foreach ([
            '0001_01_01_000000_create_users_table.php',
            '2026_04_05_093654_create_events_table.php',
            '2026_04_05_093654_create_pages_table.php',
            '2026_12_08_153758_add_content_admin_to_users_table.php',
            '2026_04_05_093654_create_news_table.php',
            '2026_12_08_153802_add_excerpt_to_events_table.php',
            '2026_12_08_153803_create_media_table.php',
            '2026_12_13_050220_upgrade_legacy_programme_content.php',
            '2026_12_16_000001_add_content_foundation.php',
            '2026_12_16_185243_allow_standalone_news_and_preserve_event_history.php',
        ] as $filename) {
            (require database_path('migrations/'.$filename))->up();
        }

        $event = Event::query()->findOrFail(41);
        expect($event->isPublished())->toBeTrue()
            ->and($event->excerpt)->toBe('Existing summary.')
            ->and(ContentDocument::render($event))->toContain('Existing text.', 'Second line.', 'More text.')
            ->and($event->getMedia('cover'))->toHaveCount(1)
            ->and($event->getMedia('content_images'))->toHaveCount(1)
            ->and($event->getMedia('gallery'))->toHaveCount(1)
            ->and(DB::table('legacy_event_media')->count())->toBe(1);

        $upgrade = require database_path('migrations/2026_12_13_050220_upgrade_legacy_programme_content.php');
        $upgrade->up();
        expect($event->fresh()->getMedia('gallery'))->toHaveCount(1);
        expect(fn () => $upgrade->down())->toThrow(RuntimeException::class, 'Restore the pre-upgrade database and storage backup');

        Storage::disk('public')->assertExists('photos/cover.jpg');
        Storage::disk('local')->assertExists($event->getFirstMedia('cover')->getPathRelativeToRoot());
        expect(Event::create(['title' => 'New draft', 'slug' => 'new-draft', 'content' => ['blocks' => []]])->exists)->toBeTrue();
    } finally {
        DB::setDefaultConnection($previous);
        Schema::clearResolvedInstance('db.schema');
        DB::purge('legacy');
    }
});
