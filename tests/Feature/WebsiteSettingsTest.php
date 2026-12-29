<?php

use App\Filament\Pages\AboutSettings;
use App\Filament\Pages\WebsiteSettings;
use App\Models\Page;
use App\Models\User;
use App\Settings\WebsiteSettings as Website;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    config(['inertia.pages.paths' => [resource_path('js/Pages')]]);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->editor = User::factory()->create(['role' => 'admin']);
});

test('website and about settings require an enabled admin', function () {
    $this->get('/admin/website-settings')->assertRedirect('/admin/login');
    $this->actingAs(User::factory()->create())->get('/admin/about-settings')->assertForbidden();
    $this->actingAs($this->editor)->get('/admin/website-settings')->assertOk();
    $this->get('/admin/about-settings')->assertOk();
});

test('public contact, social and link changes appear immediately in the selected language', function () {
    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->where('website.email', 'youthunionmv@gmail.com')->has('website.socials', 4)
        ->where('website.logo_url', null)->where('website.links.0.url', '/en/About'));
    $this->actingAs($this->editor);
    Livewire::test(WebsiteSettings::class)->fillForm([
        'name.dv' => 'ޖަމިއްޔާ',
        'contact_email' => 'hello@example.org',
        'phone' => '+960 1234567',
        'address' => ['en' => 'Malé', 'dv' => 'މާލެ'],
        'socials' => [['platform' => 'Instagram', 'url' => 'https://instagram.com/test']],
        'links' => [
            ['label' => ['en' => 'Newsroom', 'dv' => 'ޚަބަރު'], 'url' => '/News'],
            ['label' => ['en' => 'Join', 'dv' => 'ގުޅޭ'], 'url' => 'https://example.org/join'],
        ],
    ])->call('save')->assertHasNoFormErrors();
    auth()->forgetGuards();
    $this->get('/dv/News')->assertInertia(fn (Assert $page) => $page
        ->where('website.name', 'ޖަމިއްޔާ')->where('website.email', 'hello@example.org')
        ->where('website.phone', '+960 1234567')->where('website.address', 'މާލެ')
        ->has('website.socials', 1)->where('website.socials.0.icon', 'instagram')
        ->where('website.links.0.label', 'ޚަބަރު')->where('website.links.0.url', '/dv/News')
        ->where('website.links.1.url', 'https://example.org/join')->missing('website.logo'));
    $this->get('/en/Donate')->assertInertia(fn (Assert $page) => $page
        ->where('website.address', 'Malé')->where('website.links.0.label', 'Newsroom'));
});

test('website settings reject unsafe destinations and incomplete translations', function () {
    $this->actingAs($this->editor);
    Livewire::test(WebsiteSettings::class)->fillForm([
        'contact_email' => 'bad-email', 'phone' => 'invalid', 'address.en' => 'Malé',
        'socials' => [['platform' => 'Instagram', 'url' => 'javascript:alert(1)']],
        'links' => [
            ['label' => ['en' => 'Test', 'dv' => ''], 'url' => '//example.org'],
            ['label' => ['en' => 'Test', 'dv' => 'ޚަބަރު'], 'url' => 'data:text/html,test'],
        ],
    ])->call('save')->assertHasFormErrors(['contact_email', 'phone', 'address.dv', 'socials.0.url', 'links.0.label.dv', 'links.0.url', 'links.1.url']);
});

test('only the active logo is public and the original logos can be restored', function () {
    Storage::fake('local');
    $this->actingAs($this->editor);
    Livewire::test(WebsiteSettings::class)->fillForm(['logo' => ['unrelated/private.png']])->call('save')->assertHasFormErrors(['logo']);
    Livewire::test(WebsiteSettings::class)->fillForm(['logo' => [UploadedFile::fake()->image('logo.png')]])
        ->call('save')->assertHasNoFormErrors();
    $settings = app(Website::class)->refresh();
    $url = $settings->logoUrl();
    $path = $settings->logo;
    expect($url)->toStartWith('/site-logo/');
    auth()->forgetGuards();
    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('website.logo_url', $url));
    $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/png');
    $this->get('/site-logo/other.png')->assertNotFound();
    $this->actingAs($this->editor);
    Livewire::test(WebsiteSettings::class)->call('save')->assertHasNoFormErrors()
        ->fillForm(['logo' => null])->call('save')->assertHasNoFormErrors();
    $this->get($url)->assertNotFound();
    Storage::disk('local')->assertMissing($path);
});

test('about settings supply both languages and can take precedence over a published Page', function () {
    $this->get('/dv/About')->assertInertia(fn (Assert $page) => $page
        ->component('web/About')->where('alternateUrl', '/en/About')->has('about.mission'));
    $about = Page::create(['title' => 'Published about', 'slug' => 'about', 'content' => []]);
    $about->forceFill(['published_at' => now(), 'published_snapshot' => $about->draftSnapshot(['en'])])->saveQuietly();
    $this->get('/About')->assertInertia(fn (Assert $page) => $page->where('content.title', 'Published about'));
    $this->actingAs($this->editor);
    Livewire::test(AboutSettings::class)->fillForm(['mission.dv' => ''])->call('save')->assertHasFormErrors(['mission.dv'])
        ->fillForm(['use_published_page' => false, 'introduction.en' => 'Our work', 'mission.dv' => 'އަމާޒު'])
        ->call('save')->assertHasNoFormErrors();
    auth()->forgetGuards();
    $this->get('/About')->assertInertia(fn (Assert $page) => $page->where('about.introduction', 'Our work'));
    $this->get('/dv/About')->assertInertia(fn (Assert $page) => $page->where('about.mission', 'އަމާޒު'));
});
