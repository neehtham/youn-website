<?php

namespace App\Console;

use Illuminate\Support\Str;

class PodcastMatcher
{
    /** @param array<string, string> $videos */
    public function match(string $title, array $videos): ?string
    {
        [$season, $episode, $topic] = $this->parts($title);
        $titles = $numbers = [];
        foreach ($videos as $id => $video) {
            [$videoSeason, $videoEpisode, $videoTopic] = $this->parts($video);
            if ($season && $season !== $videoSeason) {
                continue;
            }

            if ($topic !== '' && $topic === $videoTopic) {
                $titles[] = $id;
            }
            if ($episode && $episode === $videoEpisode) {
                $numbers[$id] = $videoTopic;
            }
        }

        // A unique title can resolve an incorrect episode number on one platform.
        if (count($titles) === 1) {
            return $titles[0];
        }

        $both = array_intersect($titles, array_keys($numbers));
        if (count($both) === 1) {
            return reset($both);
        }

        // Spotify sometimes combines two parts that YouTube lists separately.
        if ($topic !== '' && count($numbers) === 2 && in_array($topic.'part2', $numbers, true)) {
            return array_search($topic.'part1', $numbers, true) ?: null;
        }

        if (count($numbers) !== 1) {
            return null;
        }

        $candidate = reset($numbers);
        if ($topic === '' || $candidate === '') {
            return null;
        }

        similar_text($topic, $candidate, $similarity);

        return $similarity >= 65 || str_contains($candidate, $topic) || str_contains($topic, $candidate)
            ? array_key_first($numbers)
            : null;
    }

    /** @return array{?int, ?int, string} */
    private function parts(string $title): array
    {
        $title = Str::lower($title);
        preg_match('/\bs(?:eason)?\s*(\d+)/', $title, $season);
        preg_match('/(?:\bepisode\s*|(?<=\d)e)(\d+)/', $title, $episode);
        $topic = preg_replace('/^unified\b|\bs(?:eason)?\s*\d+(?:e\d+)?|\bepisode\s*\d+|a very special episode/u', '', $title);
        $topic = preg_replace('/[^\p{L}\p{N}]/u', '', $topic);

        return [
            isset($season[1]) ? (int) $season[1] : (isset($episode[1]) ? 1 : null),
            isset($episode[1]) ? (int) $episode[1] : null,
            $topic,
        ];
    }
}
