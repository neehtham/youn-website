<?php

use App\Models\Event;
use App\Models\News;
use App\Models\Page;
use Database\Seeders\NewsShowcaseSeeder;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
    Storage::fake('local');
    $this->seed(NewsShowcaseSeeder::class);
});

test('the news showcase preserves edits and media on repeat runs', function () {
    $story = News::where('slug', 'inside-the-roundtable')->firstOrFail();
    $story->update(['title' => 'Edited locally']);
    $this->seed(NewsShowcaseSeeder::class);
    expect($story->refresh()->title)->toBe('Edited locally')
        ->and($story->getMedia('gallery'))->toHaveCount(3)
        ->and(News::count())->toBe(4)
        ->and(Event::count())->toBe(1)
        ->and(Page::count())->toBe(1);
    $this->assertDatabaseCount('users', 0);
});

test('both locales show approved news, the related programme and its gallery', function (string $locale) {
    $this->get("/{$locale}/News")->assertInertia(fn (Assert $page) => $page
        ->has('items', 3)->where('items.0.slug', 'inside-the-roundtable'));
    $this->get("/{$locale}/Programes/string-roundtable")->assertInertia(fn (Assert $page) => $page
        ->has('content.related_news', 1)->where('content.related_news.0.url', "/{$locale}/News/inside-the-roundtable"));
    $this->get("/{$locale}/News/inside-the-roundtable")->assertInertia(fn (Assert $page) => $page
        ->has('content.gallery', 3)->where('content.gallery.0.alt', $locale === 'dv' ? 'ސްޓްރިންގްގެ ގްރޫޕް ފޮޓޯ' : 'Group photo at String'));
    $this->get("/{$locale}/News/volunteer-meetup-notes")->assertNotFound();
})->with(['en', 'dv']);
