<?php

use App\Filament\Resources\Events\Pages\EditEvent;
use App\Filament\Resources\GalleryAlbums\Pages\CreateGalleryAlbum;
use App\Filament\Resources\GalleryAlbums\Pages\EditGalleryAlbum;
use App\Filament\Resources\News\Pages\CreateNews;
use App\Filament\Resources\News\Pages\EditNews;
use App\Models\Event;
use App\Models\GalleryAlbum;
use App\Models\MediaAsset;
use App\Models\News;
use App\Models\Page;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    config(['inertia.pages.paths' => [resource_path('js/Pages')]]);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Storage::fake('local');
    $this->super = User::factory()->create(['role' => 'super_admin']);
    $this->editor = User::factory()->create(['role' => 'admin']);
    $this->body = ['blocks' => [['type' => 'paragraph', 'data' => ['text' => 'Workshop details']]]];
    $this->copy = [
        'title' => 'Workshop', 'title_dv' => 'ވޯކްޝޮޕް', 'slug' => 'workshop',
        'excerpt' => 'Learn together.', 'excerpt_dv' => 'ދަސްކުރުން',
        'content' => $this->body, 'content_dv' => $this->body,
    ];
});

function phaseTwoAsset(string $label): MediaAsset
{
    $asset = new MediaAsset(['alt_text' => $label, 'alt_text_dv' => 'ފޮޓޯ', 'caption' => 'Image caption', 'caption_dv' => 'ފޮޓޯގެ ލިޔުން']);
    $asset->uploaded_by = User::where('role', 'admin')->value('id');
    $asset->save();
    $asset->addMedia(UploadedFile::fake()->image('photo.png'))->toMediaCollection('asset');

    return $asset;
}

test('approved programme schedules are bilingual, ordered and distinct from undated legacy programmes', function () {
    $this->travelTo(now()->setDate(2027, 1, 10)->setTime(8, 0));
    $details = ['location' => 'Community hall', 'location_dv' => 'ހޯލް'];
    foreach (['later' => 3, 'older' => -3, 'next' => 0, 'recent' => -1] as $slug => $days) {
        Event::create([...$this->copy, ...$details, 'slug' => $slug, 'starts_at' => now()->addDays($days)])->publish($this->super);
    }
    $legacy = Event::create([...$this->copy, 'slug' => 'legacy']);
    expect(fn () => $legacy->publish($this->super))->toThrow(ValidationException::class);
    $legacy->forceFill(['published_snapshot' => $legacy->draftSnapshot(), 'published_at' => now()->subYear()])->saveQuietly();
    $event = Event::whereSlug('next')->firstOrFail();

    $this->get('/dv/Programes')->assertInertia(fn (Assert $page) => $page
        ->where('upcoming.0.slug', 'next')->where('upcoming.1.slug', 'later')
        ->where('past.0.slug', 'recent')->where('past.1.slug', 'older')
        ->where('items.0.slug', 'legacy')->where('upcoming.0.location', 'ހޯލް'));

    $this->actingAs($this->editor);
    $form = Livewire::test(EditEvent::class, ['record' => $event->id]);
    $form->assertFormSet(['location_dv' => 'ހޯލް'])
        ->fillForm(['starts_at' => '2027-01-12 14:30:00', 'ends_at' => '2027-01-12 14:00:00'])
        ->call('save')->assertHasFormErrors(['ends_at'])
        ->fillForm(['ends_at' => '2027-01-12 16:30:00', 'location_dv' => 'އައު ތަން'])->call('save')->assertHasNoFormErrors();
    expect($event->refresh()->starts_at->format('H:i'))->toBe('09:30');
    $this->get('/dv/Programes/next')->assertInertia(fn (Assert $page) => $page
        ->where('content.starts_at', '2027-01-10T13:00:00+05:00')->where('content.location', 'ހޯލް'));
    $event->publish($this->super);
    $this->get('/dv/Programes/next')->assertInertia(fn (Assert $page) => $page
        ->where('content.starts_at', '2027-01-12T14:30:00+05:00')
        ->where('content.ends_at', '2027-01-12T16:30:00+05:00')->where('content.location', 'އައު ތަން'));
});

test('only one approved highlight appears and it expires without withdrawing either story', function () {
    $this->travelTo(now()->setDate(2027, 1, 10)->setTime(8, 0));
    $first = News::create([...$this->copy, 'is_highlighted' => true, 'highlight_ends_at' => now()->addHours(8)]);
    $second = News::create([...$this->copy, 'slug' => 'second']);
    $first->publish($this->super);
    $this->actingAs($this->editor);
    Livewire::test(EditNews::class, ['record' => $second->id])->fillForm(['is_highlighted' => true])->call('save')
        ->assertHasFormErrors(['highlight_ends_at'])->fillForm(['highlight_ends_at' => '2027-01-10 13:10:00'])
        ->call('save')->assertHasNoFormErrors();
    $this->get('/dv/News')->assertInertia(fn (Assert $page) => $page
        ->where('highlight.url', '/dv/News/workshop'));
    expect(fn () => $second->publish($this->editor))->toThrow(AuthorizationException::class);

    $second->publish($this->super);
    $this->get('/en')->assertInertia(fn (Assert $page) => $page->where('highlight.url', '/en/News/second')
        ->where('highlight.ends_at', '2027-01-10T13:10:00+05:00'));
    $second->update(['highlight_ends_at' => now()->addDay()]);
    $this->travel(10)->minutes();
    $this->get('/en/News')->assertInertia(fn (Assert $page) => $page->where('highlight', null)->has('items', 2));
    $this->get('/en/News/second')->assertOk();
    $this->get('/en/News/workshop')->assertOk();
    $second->publish($this->super);
    $second->unpublish($this->super);
    $this->get('/en/News')->assertInertia(fn (Assert $page) => $page->where('highlight', null)->has('items', 1));
});

test('news gallery images are independently ordered and frozen with translated captions', function () {
    $first = phaseTwoAsset('Discussion');
    $second = phaseTwoAsset('Team');
    $replacement = phaseTwoAsset('Pending photo');
    $createItem = fn (MediaAsset $asset, string $caption): array => [
        'media_asset_id' => $asset->id, 'alt_text' => $asset->alt_text, 'alt_text_dv' => 'ފޮޓޯ',
        'caption' => $caption, 'caption_dv' => 'ޖަމާއަތުގެ ފޮޓޯ',
    ];

    $this->actingAs($this->editor);
    Livewire::test(CreateNews::class)->fillForm([...$this->copy,
        'galleryItems' => [$createItem($first, 'A conversation'), $createItem($second, 'The team')],
    ])->call('create')->assertHasNoFormErrors();
    $story = News::sole();
    expect($story->galleryItems()->pluck('media_asset_id')->all())->toBe([$first->id, $second->id]);
    expect(fn () => $first->delete())->toThrow(ValidationException::class);
    auth()->forgetGuards();
    $this->get(MediaAsset::deliveryUrl($first->uuid))->assertNotFound();
    $story->publish($this->super);

    $this->actingAs($this->editor);
    $form = Livewire::test(EditNews::class, ['record' => $story->id]);
    $gallery = $form->get('data.galleryItems');
    $ids = array_keys($gallery);
    expect($gallery[$ids[0]]['alt_text_dv'])->toBe('ފޮޓޯ');
    $gallery[$ids[0]] = $createItem($replacement, 'A new view');
    $form->fillForm(['galleryItems' => $gallery])
        ->callAction(TestAction::make('moveUp')->schemaComponent('galleryItems')->arguments(['item' => $ids[1]]))
        ->call('save')->assertHasNoFormErrors();
    expect($story->galleryItems()->pluck('media_asset_id')->all())->toBe([$second->id, $replacement->id]);

    auth()->forgetGuards();
    $this->get('/dv/News/workshop')->assertInertia(fn (Assert $page) => $page
        ->where('content.gallery.0.url', MediaAsset::deliveryUrl($first->uuid))->where('content.gallery.0.caption', 'ޖަމާއަތުގެ ފޮޓޯ'));
    $this->get(MediaAsset::deliveryUrl($replacement->uuid))->assertNotFound();
    expect(fn () => $first->delete())->toThrow(ValidationException::class);

    $story->publish($this->super);
    $this->get('/en/News/workshop')->assertInertia(fn (Assert $page) => $page
        ->where('content.gallery.0.caption', 'The team')->where('content.gallery.1.caption', 'A new view'));
    $this->get(MediaAsset::deliveryUrl($first->uuid))->assertNotFound();
    expect($first->delete())->toBeTrue();
});

test('a single library asset can serve as a cover and an Editor.js image with separate usage states', function () {
    $asset = phaseTwoAsset('Library photo');
    $draft = phaseTwoAsset('Future photo');
    $file = fn (MediaAsset $image): array => ['type' => 'image', 'data' => ['file' => ['asset_uuid' => $image->uuid, 'url' => 'https://invalid.example']]];
    $news = News::create([...$this->copy, 'cover_media_asset_id' => $asset->id]);
    $page = Page::create([...$this->copy, 'content_dv' => ['blocks' => [...$this->body['blocks'], $file($asset)]]]);
    expect($asset->usages()->where('state', 'draft')->pluck('context')->sort()->values()->all())->toBe(['cover', 'editor_body']);
    $this->get(MediaAsset::deliveryUrl($asset->uuid))->assertNotFound();

    $news->publish($this->super);
    $page->publish($this->super);
    $this->get('/en/News/workshop')->assertInertia(fn (Assert $page) => $page->where('content.cover_alt', 'Library photo'));
    $this->get('/dv/Pages/workshop')->assertInertia(fn (Assert $page) => $page->where('content.html', fn (string $html) => str_contains($html, 'ފޮޓޯ')
        && str_contains($html, MediaAsset::deliveryUrl($asset->uuid)) && ! str_contains($html, 'invalid.example')));

    $asset->update(['alt_text' => 'Edited library description']);
    expect($news->refresh()->has_pending_changes)->toBeTrue()->and($page->refresh()->has_pending_changes)->toBeTrue();
    $this->get('/en/News/workshop')->assertInertia(fn (Assert $page) => $page->where('content.cover_alt', 'Library photo'));
    $page->update(['content_dv' => ['blocks' => [...$this->body['blocks'], $file($draft)]]]);
    $this->get(MediaAsset::deliveryUrl($draft->uuid))->assertNotFound();
    $news->unpublish($this->super);
    $this->get(MediaAsset::deliveryUrl($asset->uuid))->assertOk();
    $page->publish($this->super);
    $this->get(MediaAsset::deliveryUrl($asset->uuid))->assertNotFound();
    $this->get(MediaAsset::deliveryUrl($draft->uuid))->assertOk();

    expect(fn () => $asset->delete())->toThrow(ValidationException::class);
    $news->delete();
    expect($asset->delete())->toBeTrue();
    $page->unpublish($this->super);
    $page->update(['content_dv' => $this->body]);
    expect($draft->delete())->toBeTrue();
});

test('editors can manage curated albums and only approved dates, images, feedback and copy reach visitors', function () {
    $first = phaseTwoAsset('First photo');
    $second = phaseTwoAsset('Second photo');
    $draft = phaseTwoAsset('Pending photo');
    Mail::fake();

    $this->get('/admin/gallery-albums')->assertRedirect('/admin/login');
    $this->actingAs($this->editor);
    $input = [
        'slug' => 'showcase', 'title' => 'Showcase', 'title_dv' => 'ގެލެރީ',
        'description' => 'Friday workshop photos.', 'description_dv' => 'ފޮޓޯތައް',
        'album_date' => '2027-01-12', 'cover_media_asset_id' => $first->id, 'feedback_enabled' => true,
    ];
    Livewire::test(CreateGalleryAlbum::class)->fillForm($input)->call('create')->assertHasNoFormErrors();
    $album = GalleryAlbum::sole();
    expect(fn () => $album->publish($this->super))->toThrow(ValidationException::class);
    $this->get('/content-preview/gallery_albums/'.$album->id.'/dv')->assertOk();
    Livewire::test(EditGalleryAlbum::class, ['record' => $album->id])->fillForm(['image_ids' => [['image' => $first->id], ['image' => $second->id]]])
        ->call('save')->assertHasNoFormErrors()->assertActionHidden('publish');
    expect($album->imageAssets()->pluck('media_assets.id')->all())->toBe([$first->id, $second->id]);

    auth()->forgetGuards();
    $this->get('/dv/Gallery/showcase')->assertNotFound();
    $this->get(MediaAsset::deliveryUrl($first->uuid))->assertNotFound();
    $album->publish($this->super);
    $older = GalleryAlbum::factory()->create(['album_date' => '2027-01-01', 'cover_media_asset_id' => $second->id]);
    $older->replaceImages([$second->id]);
    $older->publish($this->super);

    $album->replaceImages([$draft->id, $first->id]);
    $album->update(['album_date' => '2026-01-01', 'cover_media_asset_id' => $draft->id, 'title_dv' => 'އައު ގެލެރީ']);
    $this->get('/dv/Gallery')->assertInertia(fn (Assert $page) => $page
        ->where('curated.0.title', 'ގެލެރީ')->where('curated.0.date', '2027-01-12')->where('curated.1.title', $older->title_dv));
    $this->get('/dv/Gallery/showcase')->assertInertia(fn (Assert $page) => $page
        ->where('alternateUrl', '/en/Gallery/showcase')->where('album.cover.url', MediaAsset::deliveryUrl($first->uuid))
        ->where('album.images.0.alt', 'ފޮޓޯ')->where('album.images.1.caption', 'ފޮޓޯގެ ލިޔުން')
        ->where('feedbackUrl', '/dv/feedback/gallery/showcase'));
    $this->post('/dv/feedback/gallery/showcase', ['name' => 'Visitor', 'email' => 'visitor@example.org', 'message' => 'Thank you'])
        ->assertRedirect('/dv/Gallery/showcase');
    $this->get(MediaAsset::deliveryUrl($draft->uuid))->assertNotFound();

    $album->publish($this->super);
    $this->get('/dv/Gallery')->assertInertia(fn (Assert $page) => $page->where('curated.0.title', $older->title_dv));
    $this->get('/en/Gallery/showcase')->assertInertia(fn (Assert $page) => $page->where('album.images.0.url', MediaAsset::deliveryUrl($draft->uuid)));
    $album->unpublish($this->super);
    $this->get(MediaAsset::deliveryUrl($draft->uuid))->assertNotFound();
    $this->get(MediaAsset::deliveryUrl($second->uuid))->assertOk();
    $this->get('/dv/Gallery/showcase')->assertNotFound();
    expect($album->delete())->toBeTrue();
});

test('the phase two upgrade keeps existing news photo URLs and moves draft order and translations into gallery items', function () {
    $migration = require database_path('migrations/2026_12_29_062232_complete_core_cms_and_media.php');
    $migration->down();

    $story = News::create($this->copy);
    $photo = $story->addMedia(UploadedFile::fake()->image('original.png'))->withCustomProperties(['alt_dv' => 'ފޮޓޯ'])
        ->usingName('Original image')->toMediaCollection('gallery');
    $removed = $story->addMedia(UploadedFile::fake()->image('removed.png'))->withCustomProperties(['draft_removed' => true])
        ->toMediaCollection('gallery');
    $approved = $story->fresh()->draftSnapshot();
    $story->forceFill(['published_snapshot' => $approved, 'published_at' => now()])->saveQuietly();

    $migration->up();
    $story->refresh();
    expect($story->published_snapshot)->toBe($approved)
        ->and($story->galleryItems()->sole()->legacy_media_uuid)->toBe($photo->uuid)
        ->and($story->galleryItems()->sole()->alt_text_dv)->toBe('ފޮޓޯ')
        ->and($story->draftSnapshot()['gallery'])->toHaveCount(1);
    $url = route('content.media', $photo->uuid, absolute: false);
    $this->get($url)->assertOk();
    $this->get(route('content.media', $removed->uuid, absolute: false))->assertNotFound();

    $story->galleryItems()->sole()->delete();
    $this->get($url)->assertOk();
    $story->publish($this->super);
    $this->get($url)->assertNotFound();
    expect($photo->fresh())->not->toBeNull();
});

test('the Editor.js library picker sends the selected private image to the correct field', function () {
    $asset = phaseTwoAsset('Selected image');
    $this->actingAs($this->editor);
    Livewire::test(CreateNews::class)->callAction(TestAction::make('insertLibraryImage')->schemaComponent('content_dv'), data: ['asset' => $asset->id])
        ->assertHasNoActionErrors()->assertDispatched('insert-library-image',
            field: 'data.content_dv', uuid: $asset->uuid, url: MediaAsset::deliveryUrl($asset->uuid));
});
