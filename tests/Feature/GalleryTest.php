<?php

use App\Models\News;
use App\Models\Page;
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
        ->component('web/Gallery')->where('alternateUrl', '/dv/Gallery')->has('images', 0));
});

test('photos are grouped across published sources with localized links and captions', function (string $locale) {
    User::factory()->create(['role' => 'admin']);
    $this->seed([NewsShowcaseSeeder::class, EditorJsShowcaseSeeder::class, PodcastShowcaseSeeder::class]);
    $response = $this->get("/{$locale}/Gallery")->assertOk();
    $images = collect($response->inertiaProps('images'));
    $sources = $images->collapse();
    $story = "/{$locale}/News/inside-the-roundtable";
    $group = $images->first(fn ($group) => collect($group)->contains('href', "/{$locale}/Podcast/meeting-the-team"));

    expect($response->inertiaProps('alternateUrl'))->toBe($locale === 'dv' ? '/en/Gallery' : '/dv/Gallery')
        ->and($images)->toHaveCount(5)
        ->and(collect($group)->pluck('category')->all())->toEqualCanonicalizing(['event', 'news', 'podcast'])
        ->and($sources->where('href', $story)->first()['alt'])->toBe($locale === 'dv' ? 'ސްޓްރިންގްގެ ގްރޫޕް ފޮޓޯ' : 'Group photo at String')
        ->and($sources->firstWhere('href', "/{$locale}/Pages/editorjs-showcase")['alt'])
        ->toBe($locale === 'dv' ? 'ސްޓްރިންގްގެ ބައިވެރިން' : 'Participants at a String discussion.')
        ->and($sources->pluck('href'))->not->toContain("/{$locale}/Podcast/questions-from-listeners");

    foreach ($sources as $source) {
        $this->get($source['url'])->assertOk();
    }
})->with(['en', 'dv']);

test('private uploads, pending edits and future publications stay out of the gallery', function () {
    $this->seed([NewsShowcaseSeeder::class, EditorJsShowcaseSeeder::class]);
    $story = News::whereSlug('inside-the-roundtable')->firstOrFail();
    $story->update(['title' => 'Not approved']);
    $upload = $story->addMedia(UploadedFile::fake()->image('secret.jpg'))->toMediaCollection('gallery');
    Page::whereSlug('editorjs-showcase')->update(['published_at' => now()->addDay()]);

    $sources = collect($this->get('/en/Gallery')->assertOk()->inertiaProps('images'))->collapse();
    expect($sources->pluck('title'))->not->toContain('Not approved')
        ->and($sources->pluck('url'))->not->toContain(route('content.media', $upload->uuid, absolute: false))
        ->and($sources->pluck('href'))->not->toContain('/en/Pages/editorjs-showcase', '/en/News/volunteer-meetup-notes');
});
