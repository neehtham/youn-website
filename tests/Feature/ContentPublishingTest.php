<?php

use App\Filament\Resources\Events\Pages\CreateEvent;
use App\Filament\Resources\Events\Pages\EditEvent;
use App\Models\ContentDocument;
use App\Models\Event;
use App\Models\News;
use App\Models\Page;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    config(['inertia.pages.paths' => [resource_path('js/Pages')]]);
});

test('content portal requires explicit access and loads the Editor.js field for each resource', function () {
    $this->get('/admin/events/create')->assertRedirect('/admin/login');

    $user = User::factory()->create();
    $this->actingAs($user)->get('/admin/events/create')->assertForbidden();

    $this->artisan('content:admin', ['email' => $user->email])->assertSuccessful();
    $this->actingAs($user->refresh());

    foreach (['events', 'news', 'pages'] as $resource) {
        $this->get("/admin/{$resource}/create")->assertOk()->assertSee('editorjs-wrapper');
    }
});

test('an editor can create a draft and publish its edited body and media', function () {
    Storage::fake('local');
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $user = User::factory()->create(['is_content_admin' => true]);
    $this->actingAs($user);

    $document = ['blocks' => [['type' => 'paragraph', 'data' => ['text' => 'Programme introduction']]]];
    Livewire::test(CreateEvent::class)->fillForm([
        'title' => 'Skills workshop',
        'slug' => 'skills-workshop',
        'excerpt' => 'An afternoon of making things together.',
        'content' => $document,
    ])->call('create')->assertHasNoFormErrors();

    $event = Event::query()->where('slug', 'skills-workshop')->firstOrFail();
    $this->assertDatabaseHas('events', ['id' => $event->id, 'published_verified_at' => null]);
    expect($event->content)->toBe($document);

    $cover = $event->addMedia(UploadedFile::fake()->image('workshop-cover.png'))->toMediaCollection('cover');
    $editor = Livewire::test(EditEvent::class, ['record' => $event->getRouteKey()]);
    $field = $editor->instance()->form->getFlatFields()['content'];
    $uploadPath = 'componentFileAttachments.'.$field->getStatePath();
    $editor->set($uploadPath, UploadedFile::fake()->image('group-photo.png'));
    $editor->call('callSchemaComponentMethod', $field->getKey(), 'processUploadedFileAndGetUrl', [
        'tempFileIdentifier' => $editor->get($uploadPath)->getFilename(),
    ])->assertHasNoErrors();
    $inline = $event->fresh()->getFirstMedia('content_images');
    expect($inline)->not->toBeNull();
    $gallery = $event->addMedia(UploadedFile::fake()->image('shared-activity.png'))->toMediaCollection('gallery');
    $inlineUrl = route('content.media', $inline->uuid, absolute: false);
    $coverUrl = route('content.media', $cover->uuid, absolute: false);
    $galleryUrl = route('content.media', $gallery->uuid, absolute: false);

    auth()->forgetGuards();
    $this->get('/Programes/skills-workshop')->assertNotFound();
    $this->get($inlineUrl)->assertNotFound();
    $this->get($galleryUrl)->assertNotFound();

    $document['blocks'][] = ['type' => 'image', 'data' => ['caption' => 'Youth volunteers', 'file' => ['media_id' => $inline->id, 'url' => $inlineUrl]]];
    $this->actingAs($user)->get($inlineUrl)->assertOk();
    Livewire::test(EditEvent::class, ['record' => $event->getRouteKey()])->fillForm([
        'content' => $document,
        'published_verified_at' => now()->subMinute()->toDateTimeString(),
    ])->call('save')->assertHasNoFormErrors();

    auth()->forgetGuards();
    $this->get('/Programes/skills-workshop')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('web/program')->where('content.title', 'Skills workshop')
        ->where('content.cover_url', $coverUrl)
        ->where('content.gallery.0.url', $galleryUrl)
        ->where('content.html', fn (string $html) => str_contains($html, '<p>Programme introduction</p>')
            && str_contains($html, $inlineUrl) && str_contains($html, 'Youth volunteers')));
    $this->get($inlineUrl)->assertOk()->assertHeader('Content-Type', 'image/png');
    $this->get($galleryUrl)->assertOk();

    $unsaved = $event->addMedia(UploadedFile::fake()->image('not-yet-in-editor.png'))->toMediaCollection('content_images');
    $this->get(route('content.media', $unsaved->uuid))->assertNotFound();
});

test('published news and pages render existing Builder content and omit unpublished records', function () {
    $legacy = [['type' => 'text', 'data' => ['body' => '<h2>What we did</h2><p>We <strong>made things</strong>.</p><ol><li>Plan<ul><li>Meet the team</li></ul></li></ol>']]];
    $event = Event::create(['title' => 'Workshop', 'slug' => 'workshop', 'content' => [], 'published_verified_at' => now()->subDay()]);
    News::create(['event_id' => $event->id, 'title' => 'Recap', 'slug' => 'recap', 'content' => $legacy, 'published_verified_at' => now()->subDay()]);
    News::create(['event_id' => $event->id, 'title' => 'Upcoming story', 'slug' => 'upcoming', 'content' => $legacy, 'published_verified_at' => now()->addDay()]);
    $about = Page::create(['title' => 'About YOUN', 'slug' => 'about', 'content' => $legacy]);

    $this->get('/Programes/workshop')->assertInertia(fn (Assert $page) => $page
        ->has('content.related_news', 1)->where('content.related_news.0.title', 'Recap'));
    $this->get('/News')->assertInertia(fn (Assert $page) => $page->has('items', 1)->where('items.0.title', 'Recap'));
    $this->get('/News/upcoming')->assertNotFound();
    $this->get('/News/recap')->assertInertia(fn (Assert $page) => $page->where('content.html', fn (string $html) => str_contains($html, '<h2>What we did</h2>') && str_contains($html, 'We <strong>made things</strong>') && str_contains($html, 'Meet the team')));
    $this->get('/About')->assertInertia(fn (Assert $page) => $page->component('web/About'));
    $this->get('/Pages/about')->assertNotFound();

    $about->update(['published_verified_at' => now()->subMinute()]);
    $this->get('/About')->assertInertia(fn (Assert $page) => $page->component('web/program')->where('content.title', 'About YOUN'));
});

test('public prose only renders approved formatting and blocks', function () {
    $event = Event::create([
        'title' => 'Workshop', 'slug' => 'workshop', 'published_verified_at' => now()->subDay(),
        'content' => ['blocks' => [
            ['type' => 'paragraph', 'data' => ['text' => '<strong>Read this</strong><a href="/News" class="unused">News</a>']],
            ['type' => 'raw', 'data' => ['html' => '<aside>Unsupported layout</aside>']],
        ]],
    ]);

    $this->get(route('event.show', $event->slug))->assertInertia(fn (Assert $page) => $page
        ->where('content.html', fn (string $html) => str_contains($html, '<strong>Read this</strong><a href="/News">News</a>')
            && ! str_contains($html, 'Unsupported layout') && ! str_contains($html, 'unused')));
});

test('legacy nested lists remain readable and hydrate with the native editor format', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->actingAs(User::factory()->create(['is_content_admin' => true]));
    $event = Event::create([
        'title' => 'Previous programme',
        'slug' => 'previous-programme',
        'content' => [['type' => 'text', 'data' => ['body' => '<ul><li>Plan<ul><li>Meet the team</li></ul></li></ul>']]],
        'published_verified_at' => now()->subDay(),
    ]);

    Livewire::test(EditEvent::class, ['record' => $event->getRouteKey()])
        ->assertSet('data.content.blocks.0.data.items', ['Plan', 'Meet the team']);

    $this->get(route('event.show', $event->slug))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('content.html', fn (string $html) => preg_match('~<li>\s*Plan\s*<ul>\s*<li>\s*Meet the team~', $html) === 1));
});

test('default seeds can run twice without overwriting programmes or creating users', function () {
    Storage::fake('local');
    $this->seed();

    $event = Event::query()->where('slug', 'string')->firstOrFail();
    expect(array_values(array_unique(array_column($event->content['blocks'], 'type'))))
        ->toEqualCanonicalizing(ContentDocument::BLOCK_TYPES)
        ->and($event->getMedia('gallery'))->toHaveCount(3);

    $event->update(['title' => 'Edited String']);
    $this->seed();
    expect($event->fresh()->title)->toBe('Edited String')
        ->and($event->fresh()->getMedia('gallery'))->toHaveCount(3);
    $this->assertDatabaseCount('events', 3);
    $this->assertDatabaseCount('users', 0);
});
