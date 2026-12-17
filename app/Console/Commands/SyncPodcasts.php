<?php

namespace App\Console\Commands;

use App\Console\PodcastMatcher;
use App\Console\UnifiedPodcastFeed;
use App\Models\MediaAsset;
use App\Models\PodcastEpisode;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Spatie\MediaLibrary\MediaCollections\Filesystem;
use Throwable;

class SyncPodcasts extends Command
{
    protected $signature = 'podcasts:sync
        {--backfill : Also check the Spotify IDs collected via Load more episodes on the Unified show}
        {--dry-run : Report proposed matches without downloading images or publishing episodes}';

    protected $description = 'Import and publish new Unified episodes with matching YouTube and Spotify links';

    public function handle(UnifiedPodcastFeed $feed, PodcastMatcher $matcher): int
    {
        $lock = Cache::lock('podcasts:sync', 7200);
        if (! $lock->get()) {
            $this->warn('A podcast import is already running.');

            return self::FAILURE;
        }

        try {
            return $this->sync($feed, $matcher);
        } catch (Throwable $exception) {
            report($exception);
            $this->error($exception->getMessage());

            return self::FAILURE;
        } finally {
            $lock->release();
        }
    }

    private function sync(UnifiedPodcastFeed $feed, PodcastMatcher $matcher): int
    {
        $videos = $feed->videos();
        $recent = $feed->recent();
        $archive = $this->option('backfill') ? File::json(resource_path('unified-spotify-archive.json'), flags: JSON_THROW_ON_ERROR) : [];
        // Keep retrying discoveries even after they leave Spotify's first page.
        $disk = Storage::disk('local');
        $pendingPath = 'podcasts/pending-spotify-ids.json';
        $pending = $disk->json($pendingPath, JSON_THROW_ON_ERROR) ?? [];
        $ids = array_unique([...array_keys($recent), ...$pending, ...$archive]);
        $this->info(count($videos).' Unified videos, '.count($ids).' Spotify episodes to check.');

        $editor = User::whereNull('disabled_at')->whereIn('role', ['admin', 'super_admin'])->oldest('id')->value('id');
        if (! $editor && ! $this->option('dry-run')) {
            throw new RuntimeException('An active content editor is needed to own imported covers.');
        }

        [$knownSpotify, $knownYoutube] = $this->existingSources();
        $retry = [];
        $added = $existing = $unmatched = $failed = 0;
        foreach (array_reverse($ids) as $id) {
            if (isset($knownSpotify[$id])) {
                $existing++;

                continue;
            }

            try {
                $source = $recent[$id] ?? $feed->episode($id);
                $title = trim($source['name'] ?? '');
                $video = $matcher->match($title, $videos);
                if (! $video || isset($knownYoutube[$video])) {
                    $this->warn("No unique available video for {$id} ({$title}).");
                    $retry[] = $id;
                    $unmatched++;

                    continue;
                }

                if ($this->option('dry-run')) {
                    $this->line("{$id} -> {$video} | {$title}");
                } else {
                    $this->importAndPublish($source, $video, $editor, $feed->cover($video));
                }
                $knownYoutube[$video] = true;
                $added++;
            } catch (Throwable $exception) {
                $retry[] = $id;
                $failed++;
                $this->error("Episode {$id}: ".$exception->getMessage());
                report($exception);
            }
        }

        foreach (array_diff_key($videos, $knownYoutube) as $video => $title) {
            $this->line("Unpaired YouTube video: {$title} (https://youtu.be/{$video})");
        }

        if (! $this->option('dry-run') && ($retry || $pending)) {
            if (! $disk->put($pendingPath, json_encode($retry, JSON_THROW_ON_ERROR))) {
                throw new RuntimeException('Could not save pending Spotify episode IDs.');
            }
        }

        $summary = ($this->option('dry-run') ? 'Proposed' : 'Published')." {$added} episodes, {$existing} existing, {$unmatched} unmatched, {$failed} failed.";
        $this->info($summary);
        if (! $this->option('dry-run')) {
            Log::log($failed || $unmatched ? 'warning' : 'info', 'Unified podcast sync. '.$summary);
        }

        return $failed || ($unmatched && ! $added && ! $existing) ? self::FAILURE : self::SUCCESS;
    }

    /** @return array{array<string, bool>, array<string, bool>} */
    private function existingSources(): array
    {
        $spotify = $youtube = [];
        foreach (PodcastEpisode::get(['source_spotify_id', 'source_youtube_id', 'spotify_url', 'youtube_url']) as $episode) {
            if ($episode->source_spotify_id) {
                $spotify[$episode->source_spotify_id] = true;
            }
            if ($episode->source_youtube_id) {
                $youtube[$episode->source_youtube_id] = true;
            }
            if (preg_match('~/episode/([a-zA-Z0-9]{22})(?:[/?#]|$)~', $episode->spotify_url, $match)) {
                $spotify[$match[1]] = true;
            }
            if (preg_match('~(?:[?&]v=|youtu\.be/|/embed/|/shorts/)([\w-]{11})(?:[?&#/]|$)~', $episode->youtube_url, $match)) {
                $youtube[$match[1]] = true;
            }
        }

        return [$spotify, $youtube];
    }

    private function importAndPublish(array $source, string $video, int $editor, string $image): void
    {
        $title = Str::limit(trim($source['name']), 255, '');
        $description = trim(strip_tags($source['description'] ?? '')) ?: $title;
        $released = data_get($source, 'releaseDate.isoString');
        $asset = new MediaAsset(['alt_text' => $title]);
        $asset->uploaded_by = $editor;
        $media = null;

        try {
            DB::transaction(function () use ($source, $video, $title, $description, $released, $asset, $image, &$media): void {
                $asset->save();
                $media = $asset->addMediaFromString($image)->usingFileName($video.'.jpg')->toMediaCollection('asset');
                $episode = new PodcastEpisode([
                    'title' => $title,
                    'slug' => Str::slug(Str::limit($title, 140, '')).'-'.strtolower($source['id']),
                    'description' => Str::limit($description, 10000, ''),
                    'youtube_url' => 'https://www.youtube.com/watch?v='.$video,
                    'spotify_url' => 'https://open.spotify.com/episode/'.$source['id'],
                    'cover_media_asset_id' => $asset->id,
                ]);
                $episode->source_spotify_id = $source['id'];
                $episode->source_youtube_id = $video;
                $episode->source_released_at = $released ? Carbon::parse($released)->utc() : null;
                $episode->save();
                $episode->publishFromConsole();
            });
        } catch (Throwable $exception) {
            if ($media) {
                app(Filesystem::class)->removeAllFiles($media);
            }

            throw $exception;
        }
    }
}
