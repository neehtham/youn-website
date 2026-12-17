<?php

namespace App\Filament\Resources\PodcastEpisodes\Pages;

use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\PodcastEpisodes\PodcastEpisodeResource;
use App\Models\Page;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPodcastEpisodes extends ListRecords
{
    protected static string $resource = PodcastEpisodeResource::class;

    protected function getHeaderActions(): array
    {
        $intro = Page::where('slug', 'podcast')->value('id');

        return [
            Action::make('intro')->label($intro ? 'Edit introduction' : 'Create introduction')->color('gray')
                ->url($intro ? PageResource::getUrl('edit', ['record' => $intro]) : PageResource::getUrl('create', ['intro' => 'podcast'])),
            Action::make('view')->label('View podcast')->url(route('podcast.index'))->openUrlInNewTab()->color('gray'),
            CreateAction::make(),
        ];
    }
}
