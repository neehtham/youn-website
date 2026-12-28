<?php

use App\Models\Event;
use App\Models\News;
use App\Models\User;
use Database\Seeders\EditorJsShowcaseSeeder;
use Database\Seeders\NewsShowcaseSeeder;
use Database\Seeders\PodcastShowcaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
    Storage::fake('local');
    config(['inertia.pages.paths' => [resource_path('js/Pages')]]);
});

test('the standalone gallery works without any publications', function () {
    $this->get('/Gallery')->assertInertia(fn (Assert $page) => $page
        ->component('web/Gallery')->where('alternateUrl', '/dv/Gallery')->has('albums', 0));
});

test('only photos inside published news and events appear, excluding covers, pages and podcasts', function (string $locale) {
    User::factory()->create(['role' => 'admin']);
    $this->seed([NewsShowcaseSeeder::class, EditorJsShowcaseSeeder::class, PodcastShowcaseSeeder::class]);
    $story = News::whereSlug('inside-the-roundtable')->firstOrFail();

    $response = $this->get("/{$locale}/Gallery")->assertInertia(fn (Assert $page) => $page
        ->where('alternateUrl', $locale === 'dv' ? '/en/Gallery' : '/dv/Gallery')
        ->has('albums', 1)
        ->where('albums.0.category', 'news')
        ->where('albums.0.title', $story->published_snapshot['locales'][$locale]['title'])
        ->where('albums.0.href', "/{$locale}/News/inside-the-roundtable")
        ->has('albums.0.images', 3)
        ->where('albums.0.images.0.alt', $locale === 'dv' ? 'ސްޓްރިންގްގެ ގްރޫޕް ފޮޓޯ' : 'Group photo at String'));

    $urls = array_column($response->inertiaProps('albums.0.images'), 'url');
    expect($urls)->toBe($story->getMedia('gallery')->map(fn ($photo) => route('content.media', $photo->uuid, absolute: false))->all())
        ->not->toContain(route('content.media', $story->published_snapshot['cover'], absolute: false));

    foreach ($urls as $url) {
        $this->get($url)->assertOk();
    }
})->with(['en', 'dv']);

test('each publication has its own album with gallery photos and localized inline images', function () {
    $this->seed(NewsShowcaseSeeder::class);
    $event = Event::whereSlug('string-roundtable')->firstOrFail();
    $gallery = $event->addMedia(UploadedFile::fake()->image('participants.jpg'))->toMediaCollection('gallery');
    $inline = $event->addMedia(UploadedFile::fake()->image('discussion.jpg'))->toMediaCollection($event->editorjsMediaCollectionName());
    $snapshot = $event->fresh()->draftSnapshot();
    $block = ['type' => 'image', 'data' => ['file' => ['media_id' => $inline->id], 'caption' => '<b>Discussion</b>']];
    $snapshot['locales']['en']['content']['blocks'] = [$block, $block];
    $event->forceFill(['published_snapshot' => $snapshot, 'published_at' => now()])->saveQuietly();

    $this->get('/en/Gallery')->assertInertia(fn (Assert $page) => $page
        ->has('albums', 2)
        ->where('albums.0.category', 'event')
        ->where('albums.0.href', '/en/Programes/string-roundtable')
        ->has('albums.0.images', 2)
        ->where('albums.0.images.0.url', route('content.media', $gallery->uuid, absolute: false))
        ->where('albums.0.images.1.url', route('content.media', $inline->uuid, absolute: false))
        ->where('albums.0.images.1.alt', 'Discussion')
        ->where('albums.1.category', 'news'));
    $this->get('/dv/Gallery')->assertInertia(fn (Assert $page) => $page
        ->where('albums.0.href', '/dv/Programes/string-roundtable')->has('albums.0.images', 1));
});

test('private uploads, pending edits and future publications stay out of the gallery', function () {
    $this->seed(NewsShowcaseSeeder::class);
    $story = News::whereSlug('inside-the-roundtable')->firstOrFail();
    $story->update(['title' => 'Not approved']);
    $story->addMedia(UploadedFile::fake()->image('secret.jpg'))->toMediaCollection('gallery');

    $this->get('/en/Gallery')->assertInertia(fn (Assert $page) => $page
        ->has('albums', 1)->has('albums.0.images', 3)
        ->where('albums.0.title', $story->published_snapshot['locales']['en']['title']));

    $story->forceFill(['published_at' => now()->addDay()])->saveQuietly();
    $this->get('/en/Gallery')->assertInertia(fn (Assert $page) => $page->has('albums', 0));
});
