<?php

use App\Filament\Resources\News\Pages\ListNews;
use App\Models\Event;
use App\Models\News;
use App\Models\Page;
use App\Models\User;
use Database\Seeders\NewsShowcaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;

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
    $this->get("/{$locale}")->assertInertia(fn (Assert $page) => $page
        ->has('news', 3)->where('news.0.url', "/{$locale}/News/inside-the-roundtable")
        ->where('news.1.title', $locale === 'dv' ? 'ފުރަތަމަ ފަހަރަށް ވޮލަންޓިއަރުކުރާ މީހުންނަށް' : 'A guide for first-time volunteers'));
    $this->get("/{$locale}/News")->assertInertia(fn (Assert $page) => $page
        ->has('items', 3)->where('items.0.slug', 'inside-the-roundtable'));
    $this->get("/{$locale}/Programes/string-roundtable")->assertInertia(fn (Assert $page) => $page
        ->has('content.related_news', 1)->where('content.related_news.0.url', "/{$locale}/News/inside-the-roundtable"));
    $this->get("/{$locale}/News/inside-the-roundtable")->assertInertia(fn (Assert $page) => $page
        ->where('content.related_event.url', "/{$locale}/Programes/string-roundtable")
        ->has('content.published_at')
        ->has('content.gallery', 3)->where('content.gallery.0.alt', $locale === 'dv' ? 'ސްޓްރިންގްގެ ގްރޫޕް ފޮޓޯ' : 'Group photo at String'));
    $this->get("/{$locale}/News/volunteer-meetup-notes")->assertNotFound();
})->with(['en', 'dv']);

test('editors can distinguish review items and open published translations from the panel', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    Livewire::test(ListNews::class)
        ->assertCanSeeTableRecords(News::all())
        ->assertSee('Needs review')->assertSee('Pending changes')->assertSee('Published')
        ->assertSee('Standalone')->assertSee('String roundtable')
        ->assertSee('/en/News/inside-the-roundtable', false)
        ->assertSee('/dv/News/inside-the-roundtable', false)
        ->assertDontSee('/en/News/volunteer-meetup-notes', false);
    $this->get('/admin/events')->assertOk()->assertSee('/dv/Programes/string-roundtable', false);
    $this->get('/admin/pages')->assertOk()->assertSee('/en/Pages/editorjs-showcase', false);
});

test('the dashboard links editors to recent stories and their live versions', function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    $story = News::where('slug', 'inside-the-roundtable')->firstOrFail();
    $this->get('/admin')->assertOk()
        ->assertSee('Recently edited news')->assertSee('Needs review')->assertSee('Pending changes')
        ->assertSee("/admin/news/{$story->id}/edit", false)
        ->assertSee('/dv/News/inside-the-roundtable', false);
});
