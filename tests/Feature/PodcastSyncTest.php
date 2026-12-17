<?php

use App\Console\PodcastMatcher;
use App\Console\UnifiedPodcastFeed;
use App\Models\MediaAsset;
use App\Models\PodcastEpisode;
use App\Models\User;
use Database\Seeders\PodcastShowcaseSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
    Storage::fake('local');
    Http::preventStrayRequests();
    $this->editor = User::factory()->create(['role' => 'admin']);
});

function fakeUnifiedPages(string $thumbnail, string $title = 'Unified S2E6 - Habits'): void
{
    $show = '7tp21rVIKuPg6gmroy0HpI';
    $episode = [
        '__typename' => 'Episode', 'id' => 'abcdefghijklmnopqrstuv', 'name' => $title,
        'description' => 'A talk on habits.', 'releaseDate' => ['isoString' => '2026-08-10T15:12:00Z'],
    ];
    $state = ['entities' => ['items' => ["spotify:show:{$show}" => [
        'id' => $show, 'pages' => ['items' => [['entity' => ['data' => $episode]]]],
    ]]]];
    $video = fn (string $name, string $id) => ['lockupViewModel' => [
        'contentId' => $id, 'contentType' => 'LOCKUP_CONTENT_TYPE_VIDEO',
        'metadata' => ['lockupMetadataViewModel' => ['title' => ['content' => $name]]],
    ]];
    $youtube = [
        'metadata' => ['channelMetadataRenderer' => ['externalId' => 'UCDyxabBWhaOu8T4eI71rU_g']],
        'contents' => [$video('UNIFIED. S2: Episode 6 - Habits', 'aBc_123-xYz'), $video('Highlights', 'XYZ12345678')],
    ];
    Http::fake([
        'www.youtube.com/*' => Http::response('<script>var ytInitialData = '.json_encode($youtube).';</script>'),
        "open.spotify.com/show/{$show}" => Http::response('<script id="initialState" type="text/plain">'.base64_encode(json_encode($state)).'</script>'),
        'i.ytimg.com/vi/aBc_123-xYz/hqdefault.jpg' => Http::response($thumbnail),
    ]);
}

test('the sync publishes both locales immediately and leaves later edits and withdrawals alone', function () {
    fakeUnifiedPages(UploadedFile::fake()->image('cover.jpg')->get());
    $this->artisan('podcasts:sync --dry-run')->assertSuccessful();
    expect(PodcastEpisode::count())->toBe(0);
    Http::assertNotSent(fn (Request $request) => str_contains($request->url(), 'ytimg.com'));

    $this->artisan('podcasts:sync')->assertSuccessful();
    $episode = PodcastEpisode::sole();
    expect($episode->isPublished())->toBeTrue()
        ->and($episode->translate('title', 'dv', fallback: false))->toBeNull()
        ->and($episode->title)->toBe('Unified S2E6 - Habits')
        ->and($episode->description)->toBe('A talk on habits.')
        ->and($episode->source_released_at->toDateString())->toBe('2026-08-10')
        ->and($episode->spotify_url)->toBe('https://open.spotify.com/episode/abcdefghijklmnopqrstuv')
        ->and($episode->youtube_url)->toBe('https://www.youtube.com/watch?v=aBc_123-xYz')
        ->and($episode->cover->hasMedia('asset'))->toBeTrue()
        ->and($episode->cover->uploaded_by)->toBe($this->editor->id);

    $this->get('/media-assets/'.$episode->cover->uuid)->assertOk();
    $this->get('/en/Podcast')->assertInertia(fn (Assert $page) => $page->where('episodes.0.title', $episode->title));
    $this->get('/dv/Podcast/'.$episode->slug)->assertInertia(fn (Assert $page) => $page
        ->where('episodes.0.title', $episode->title)
        ->where('episodes.0.original_fields', ['title', 'description', 'alt_text']));
    $this->assertDatabaseHas('publication_logs', ['publishable_id' => $episode->id, 'action' => 'published_on_import', 'actor_id' => null]);
    $episode->update(['title' => 'Editorial title', 'spotify_url' => 'https://open.spotify.com/episode/new-link']);
    $this->artisan('podcasts:sync')->expectsOutputToContain('1 existing')->assertSuccessful();
    expect(PodcastEpisode::sole()->title)->toBe('Editorial title')->and(MediaAsset::count())->toBe(1);
    $this->get('/en/Podcast')->assertInertia(fn (Assert $page) => $page->where('episodes.0.title', 'Unified S2E6 - Habits'));
    $episode->unpublish(User::factory()->create(['role' => 'super_admin']));
    $this->artisan('podcasts:sync')->expectsOutputToContain('1 existing')->assertSuccessful();
    $this->get('/media-assets/'.$episode->cover->uuid)->assertNotFound();
    $this->get('/en/Podcast/'.$episode->slug)->assertNotFound();
    $this->assertDatabaseCount('publication_logs', 2);
});

test('bulk publishing covers existing podcast drafts and preserves translations and pending changes', function () {
    $this->seed(PodcastShowcaseSeeder::class);
    $live = PodcastEpisode::where('slug', 'meeting-the-team')->firstOrFail();
    $live->update(['title' => 'Pending title']);
    $draft = PodcastEpisode::where('slug', 'questions-from-listeners')->firstOrFail();
    $draft->update(['title_dv' => 'ސުވާލުތައް']);
    $this->artisan('podcasts:publish-drafts')->expectsOutputToContain('Published 1 drafts')->assertSuccessful();
    $this->artisan('podcasts:publish-drafts')->expectsOutputToContain('Published 0 drafts')->assertSuccessful();

    expect(PodcastEpisode::published('en')->count())->toBe(3)
        ->and(PodcastEpisode::published('dv')->count())->toBe(3)
        ->and($live->fresh()->has_pending_changes)->toBeTrue()
        ->and($live->fresh()->published_snapshot['locales']['en']['title'])->toBe('Meeting the team');
    $this->get('/dv/Podcast/questions-from-listeners')->assertInertia(fn (Assert $page) => $page
        ->where('episodes.0.title', 'ސުވާލުތައް')->where('episodes.0.original_fields', ['description']));
    $this->assertDatabaseHas('publication_logs', ['action' => 'published_by_command', 'actor_id' => null]);
    $this->assertDatabaseCount('publication_logs', 1);
    fakeUnifiedPages(UploadedFile::fake()->image('cover.jpg')->get());
    $this->artisan('podcasts:sync')->assertSuccessful();
    $this->get('/en/Podcast')->assertInertia(fn (Assert $page) => $page
        ->has('episodes', 4)->where('episodes.0.is_sample', false)
        ->where('episodes.0.released_at', '2026-08-10T20:12:00+05:00')
        ->where('episodes.1.is_sample', true));
});

test('an invalid cover does not create an episode or orphan an asset', function () {
    fakeUnifiedPages('not an image');
    $this->artisan('podcasts:sync')->assertFailed();
    expect(PodcastEpisode::count())->toBe(0)->and(MediaAsset::count())->toBe(0);
});

test('a late YouTube release can match a pending episode after it leaves the recent list', function () {
    fakeUnifiedPages(UploadedFile::fake()->image('art.jpg')->get(), 'Unified S2E7 - Teamwork');
    $this->artisan('podcasts:sync')->assertFailed();
    $disk = Storage::disk('local');
    expect($disk->json('podcasts/pending-spotify-ids.json'))->toBe(['abcdefghijklmnopqrstuv']);

    $this->mock(UnifiedPodcastFeed::class, function ($feed) {
        $feed->shouldReceive('videos')->andReturn(['aBc_123-xYz' => 'Unified S2E7 - Teamwork']);
        $feed->shouldReceive('recent')->andReturn([]);
        $feed->shouldReceive('episode')->once()->with('abcdefghijklmnopqrstuv')
            ->andReturn(['id' => 'abcdefghijklmnopqrstuv', 'name' => 'Unified S2E7 - Teamwork']);
        $feed->shouldReceive('cover')->andReturn(UploadedFile::fake()->image('cover.jpg')->get());
    });
    $this->artisan('podcasts:sync')->assertSuccessful();
    expect(PodcastEpisode::sole()->title)->toBe('Unified S2E7 - Teamwork')
        ->and($disk->json('podcasts/pending-spotify-ids.json'))->toBe([]);
});

test('a changed source page fails visibly and cannot create records', function () {
    Http::fake(['*' => Http::response('<html>Consent required</html>')]);
    $this->artisan('podcasts:sync')->assertFailed();
    expect(PodcastEpisode::count())->toBe(0);
});

test('the matcher handles title differences and refuses ambiguous or unrelated videos', function () {
    $matcher = new PodcastMatcher;
    $videos = [
        'first' => 'Unified. Episode 6 - The mic - Part 1',
        'second' => 'Unified. Episode 6 - The mic - Part 2',
        'other' => 'Unified. S2: Episode 6 - Habits',
        'mislabeled' => 'Unified Episode 24 - Relationships',
        'otherTopic' => 'Unified Episode 23 - Artificial Intelligence',
        'same' => 'Unified S2: Episode 23 - F.O.M.O Fear of missing out',
    ];
    expect($matcher->match('Unified Episode 6 - The mic', $videos))->toBe('first')
        ->and($matcher->match('UNIFIED Season 2 Episode 6 - Habits', $videos))->toBe('other')
        ->and($matcher->match('Unified Episode 23 - Relationships', $videos))->toBe('mislabeled')
        ->and($matcher->match('F.O.M.O Fear of missing out', $videos))->toBe('same')
        ->and($matcher->match('Habits', [...$videos, 'extra' => 'Unified Episode 13 - Habits']))->toBeNull()
        ->and($matcher->match('Unified S2 Episode 6 - Education', $videos))->toBeNull();
});

test('the scheduler runs at the start of Friday in the Maldives with overlapping jobs blocked', function () {
    $event = collect(app(Schedule::class)->events())->sole(fn ($event) => str_contains($event->command, 'podcasts:sync'));
    expect($event->timezone)->toBe('Indian/Maldives')
        ->and($event->withoutOverlapping)->toBeTrue()
        ->and($event->nextRunDate(Carbon::parse('2026-12-17 18:59:00 UTC'))->utc()->toDateTimeString())->toBe('2026-12-17 19:00:00');
});
