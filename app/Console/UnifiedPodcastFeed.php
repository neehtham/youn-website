<?php

namespace App\Console;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class UnifiedPodcastFeed
{
    private const SHOW = '7tp21rVIKuPg6gmroy0HpI';

    private const CHANNEL = 'UCDyxabBWhaOu8T4eI71rU_g';

    private const PLAYLIST = 'PL8348fvnz_HyMRJSeoBWcmvw34tld6Xxr';

    /** @return array<string, string> Video ID to title. */
    public function videos(): array
    {
        $channel = $this->youtube('https://www.youtube.com/@youthunionmv/videos');
        if (data_get($channel, 'metadata.channelMetadataRenderer.externalId') !== self::CHANNEL) {
            throw new RuntimeException('Unexpected YouTube channel. Check the Youth Union handle.');
        }

        $playlist = $this->youtube('https://www.youtube.com/playlist?list='.self::PLAYLIST);
        $videos = [];
        foreach ([$playlist, $channel] as $source) {
            foreach ($this->videoRows($source['contents'] ?? []) as $id => $title) {
                if (preg_match('/^Unified\b/iu', $title) && preg_match('/^[\w-]{11}$/D', $id)) {
                    $videos[$id] = $title;
                }
            }
        }

        if (! $videos) {
            throw new RuntimeException('No Unified videos found. Check YouTube page markup.');
        }

        return $videos;
    }

    private function youtube(string $url): array
    {
        $html = $this->fetch($url);
        if (! preg_match('~var ytInitialData\s*=\s*(\{.*?\})\s*;\s*</script>~s', $html, $match)) {
            throw new RuntimeException('YouTube did not return channel data.');
        }

        return json_decode($match[1], true, flags: JSON_THROW_ON_ERROR);
    }

    /** @return \Generator<string, string> */
    private function videoRows(array $node): \Generator
    {
        if (isset($node['lockupViewModel'])) {
            $video = $node['lockupViewModel'];
            if (($video['contentType'] ?? null) === 'LOCKUP_CONTENT_TYPE_VIDEO') {
                yield $video['contentId'] => data_get($video, 'metadata.lockupMetadataViewModel.title.content', '');
            }

            return;
        }

        foreach (['playlistVideoRenderer', 'videoRenderer'] as $renderer) {
            if (isset($node[$renderer]['videoId'])) {
                yield $node[$renderer]['videoId'] => data_get($node[$renderer], 'title.runs.0.text', '');

                return;
            }
        }

        foreach ($node as $child) {
            if (is_array($child)) {
                yield from $this->videoRows($child);
            }
        }
    }

    /** @return array<string, array> The most recent public Spotify entries, keyed by episode ID. */
    public function recent(): array
    {
        $show = $this->spotify('show', self::SHOW);
        $episodes = [];
        foreach (data_get($show, 'pages.items', []) as $item) {
            $episode = data_get($item, 'entity.data');
            if (($episode['__typename'] ?? null) === 'Episode' && preg_match('/^[A-Za-z0-9]{22}$/D', $episode['id'] ?? '')) {
                $episodes[$episode['id']] = $episode;
            }
        }

        if (! $episodes) {
            throw new RuntimeException('Spotify returned no episodes. Check the Unified show page.');
        }

        return $episodes;
    }

    public function episode(string $id): array
    {
        $episode = $this->spotify('episode', $id);
        if (data_get($episode, 'showOrAudiobook.data.id') !== self::SHOW) {
            throw new RuntimeException("Spotify episode {$id} does not belong to Unified.");
        }

        return $episode;
    }

    private function spotify(string $type, string $id): array
    {
        $html = $this->fetch("https://open.spotify.com/{$type}/{$id}");
        if (! preg_match('~<script[^>]*\bid="initialState"[^>]*>([^<]+)</script>~', $html, $matches)) {
            throw new RuntimeException('Spotify did not return public episode data.');
        }
        $state = json_decode(base64_decode($matches[1], true) ?: '', true, flags: JSON_THROW_ON_ERROR);
        $entity = $state['entities']['items']["spotify:{$type}:{$id}"] ?? null;
        if (($entity['id'] ?? null) !== $id) {
            throw new RuntimeException("Missing Spotify {$type} {$id}.");
        }

        return $entity;
    }

    public function cover(string $videoId): string
    {
        $image = $this->fetch("https://i.ytimg.com/vi/{$videoId}/hqdefault.jpg");
        if (strlen($image) > 5 * 1024 * 1024 || (@getimagesizefromstring($image)['mime'] ?? null) !== 'image/jpeg') {
            throw new RuntimeException("Invalid YouTube thumbnail for {$videoId}.");
        }

        return $image;
    }

    private function fetch(string $url): string
    {
        return Http::connectTimeout(5)->timeout(20)->withoutRedirecting()
            ->retry([500, 1500], fn (Throwable $exception): bool => $exception instanceof ConnectionException
                || ($exception instanceof RequestException && $exception->response->serverError()))
            ->get($url)->throw()->body();
    }
}
