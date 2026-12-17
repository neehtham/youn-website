<?php

namespace App\Console\Commands;

use App\Models\PodcastEpisode;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

class PublishPodcastDrafts extends Command
{
    protected $signature = 'podcasts:publish-drafts';

    protected $description = 'Publish all current podcast drafts once, including manually created episodes';

    public function handle(): int
    {
        $published = $failed = 0;
        $drafts = PodcastEpisode::whereNull('published_snapshot')->whereNull('published_at')->lazyById();

        foreach ($drafts as $episode) {
            try {
                if ($episode->publishFromConsole()) {
                    $published++;
                }
            } catch (ValidationException $exception) {
                $this->error("Episode {$episode->id}: ".$exception->getMessage());
                $failed++;
            }
        }

        $this->info("Published {$published} drafts, {$failed} failed.");

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
