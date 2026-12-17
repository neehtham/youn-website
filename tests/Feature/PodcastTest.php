<?php

use App\Filament\Resources\MediaAssets\Pages\ManageMediaAssets;
use App\Filament\Resources\PodcastEpisodes\Pages\CreatePodcastEpisode;
use App\Filament\Resources\PodcastEpisodes\Pages\EditPodcastEpisode;
use App\Models\MediaAsset;
use App\Models\Page;
use App\Models\PodcastEpisode;
use App\Models\User;
use Database\Seeders\PodcastShowcaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    Storage::fake('local');
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->editor = User::factory()->create(['role' => 'admin']);
    $this->publisher = User::factory()->create(['role' => 'super_admin']);
    $this->actingAs($this->editor);
    $this->episode = [
        'title' => 'Joining the team', 'description' => 'A conversation with volunteers.', 'slug' => 'joining',
        'title_dv' => 'ޓީމު', 'description_dv' => 'ވޮލަންޓިއަރުން',
        'youtube_url' => 'https://youtu.be/example', 'spotify_url' => 'https://open.spotify.com/episode/example',
    ];
});

function podcastCover(): MediaAsset
{
    $asset = MediaAsset::create(['alt_text' => 'A volunteer', 'alt_text_dv' => 'ވޮލަންޓިއަރެއް']);
    $asset->addMedia(UploadedFile::fake()->image('cover.png'))->toMediaCollection('asset');

    return $asset;
}

test('editors can upload covers, validate platform links, preview and manage drafts', function () {
    Livewire::test(ManageMediaAssets::class)->callAction('create', data: [
        'asset' => [UploadedFile::fake()->image('volunteers.png')], 'alt_text' => 'Two volunteers', 'alt_text_dv' => 'ދެ ވޮލަންޓިއަރުން',
    ])->assertHasNoActionErrors();

    $cover = MediaAsset::sole();
    expect($cover->hasMedia('asset'))->toBeTrue()->and($cover->uploaded_by)->toBe($this->editor->id);
    Livewire::test(CreatePodcastEpisode::class)
        ->fillForm([...$this->episode, 'cover_media_asset_id' => $cover->id,
            'youtube_url' => 'https://youtube.com.example.org/watch', 'spotify_url' => 'ftp://open.spotify.com/episode/test'])
        ->call('create')->assertHasFormErrors(['youtube_url', 'spotify_url'])
        ->fillForm($this->episode)->call('create')->assertHasNoFormErrors();

    $episode = PodcastEpisode::sole();
    expect($episode->feedback_enabled)->toBeFalse();
    Livewire::test(EditPodcastEpisode::class, ['record' => $episode->id])->assertFormSet(['title_dv' => 'ޓީމު'])
        ->fillForm(['title' => 'Draft title'])->call('save')->assertHasNoFormErrors();
    $this->get('/content-preview/podcast_episodes/'.$episode->id.'/en')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('episodes.0.title', 'Draft title')->where('preview', true));
    expect(fn () => $episode->publish($this->editor))->toThrow(AuthorizationException::class);
    auth()->forgetGuards();
    $this->get('/Podcast/joining')->assertNotFound();
    $this->get('/media-assets/'.$cover->uuid)->assertNotFound();
    $this->get('/content-preview/podcast_episodes/'.$episode->id.'/dv')->assertRedirect();
    $this->actingAs($this->editor);
    Livewire::test(EditPodcastEpisode::class, ['record' => $episode->id])->callAction('delete');
    expect(PodcastEpisode::count())->toBe(0)->and($cover->usages()->count())->toBe(0);
});

test('publications freeze translations and cover access until republished or withdrawn', function () {
    $first = podcastCover();
    $next = podcastCover();
    $episode = PodcastEpisode::create([...$this->episode, 'cover_media_asset_id' => $first->id, 'description_dv' => null]);
    expect(fn () => $episode->publish($this->publisher))->toThrow(ValidationException::class);
    $episode->update(['description_dv' => 'ވޮލަންޓިއަރުން']);
    $episode->publish($this->publisher);
    $episode->update(['cover_media_asset_id' => $next->id, 'title_dv' => 'އައު ޓީމު', 'feedback_enabled' => true]);
    expect($episode->fresh()->has_pending_changes)->toBeTrue();
    expect(fn () => $episode->delete())->toThrow(ValidationException::class);
    expect(fn () => $first->delete())->toThrow(ValidationException::class);
    expect(fn () => $next->delete())->toThrow(ValidationException::class);
    auth()->forgetGuards();
    $this->get('/dv/Podcast/joining')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('episodes.0.title', 'ޓީމު')->where('episodes.0.feedback_enabled', false)
        ->where('episodes.0.alt_text', 'ވޮލަންޓިއަރެއް')->where('alternateUrl', '/en/Podcast/joining'));
    $this->get('/media-assets/'.$first->uuid)->assertOk();
    $this->get('/media-assets/'.$next->uuid)->assertNotFound();
    $episode->publish($this->publisher);
    $this->get('/media-assets/'.$first->uuid)->assertNotFound();
    $this->get('/media-assets/'.$next->uuid)->assertOk();
    $this->get('/dv/Podcast')->assertInertia(fn (Assert $page) => $page
        ->where('episodes.0.title', 'އައު ޓީމު')->where('episodes.0.feedback_enabled', true));
    expect(fn () => $episode->unpublish($this->editor))->toThrow(AuthorizationException::class);
    $episode->unpublish($this->publisher);
    $this->get('/media-assets/'.$next->uuid)->assertNotFound();
    $this->get('/en/Podcast')->assertInertia(fn (Assert $page) => $page->has('episodes', 0));
    $this->assertDatabaseHas('publication_logs', ['publishable_type' => PodcastEpisode::class, 'action' => 'republished']);
});

test('the repeatable showcase lists only published episodes in newest first order with the published introduction', function () {
    $this->seed(PodcastShowcaseSeeder::class);
    $page = Page::where('slug', 'podcast')->sole();
    $page->update(['title' => 'Unpublished heading']);
    PodcastEpisode::where('slug', 'meeting-the-team')->firstOrFail()->update(['title' => 'Pending revision']);
    $this->seed(PodcastShowcaseSeeder::class);

    expect($page->fresh()->title)->toBe('Unpublished heading')
        ->and(PodcastEpisode::count())->toBe(3)
        ->and(MediaAsset::count())->toBe(3);
    $this->get('/admin/podcast-episodes')->assertOk()
        ->assertSee('Pending revision')->assertSee('Questions from listeners')
        ->assertSee('/dv/Podcast/meeting-the-team', false)->assertSee("/admin/pages/{$page->id}/edit", false);
    auth()->forgetGuards();
    $this->get('/Podcast')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('intro.title', 'Unified podcast')->where('intro.html', fn (string $html) => str_contains($html, 'On Unified'))
        ->has('episodes', 2)->where('episodes.0.url', '/en/Podcast/finding-your-voice')
        ->where('episodes.1.title', 'Meeting the team')->where('alternateUrl', '/dv/Podcast'));
    $this->get('/dv/Podcast')->assertInertia(fn (Assert $page) => $page->where('intro.title', 'ޔުނިފައިޑް ޕޮޑްކާސްޓް')
        ->where('episodes.0.url', '/dv/Podcast/finding-your-voice')->where('episodes.1.title', 'ޓީމާ ތަޢާރަފުވުން'));
    $this->get('/dv/Podcast/questions-from-listeners')->assertNotFound();
});

test('shared cover edits mark affected publications for review without changing live alternative text', function () {
    $cover = podcastCover();
    $first = PodcastEpisode::create([...$this->episode, 'cover_media_asset_id' => $cover->id]);
    $second = PodcastEpisode::create([...$this->episode, 'cover_media_asset_id' => $cover->id, 'slug' => 'second']);
    $first->publish($this->publisher);
    $second->publish($this->publisher);

    $cover->update(['alt_text_dv' => 'އައު ފޮޓޯ']);
    expect($first->fresh()->has_pending_changes)->toBeTrue()->and($second->fresh()->has_pending_changes)->toBeTrue();
    $first->publish($this->publisher);
    auth()->forgetGuards();
    $this->get('/dv/Podcast/joining')->assertInertia(fn (Assert $page) => $page->where('episodes.0.alt_text', 'އައު ފޮޓޯ'));
    $this->get('/dv/Podcast/second')->assertInertia(fn (Assert $page) => $page->where('episodes.0.alt_text', 'ވޮލަންޓިއަރެއް'));
    $first->unpublish($this->publisher);
    $this->get('/media-assets/'.$cover->uuid)->assertOk();
});
