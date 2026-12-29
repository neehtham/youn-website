<?php

namespace App\Filament\Resources\PodcastEpisodes\Pages;

use App\Filament\Forms\PublicationActions;
use App\Filament\Resources\PodcastEpisodes\PodcastEpisodeResource;
use Filament\Resources\Pages\EditRecord;

class EditPodcastEpisode extends EditRecord
{
    protected static string $resource = PodcastEpisodeResource::class;

    protected function getHeaderActions(): array
    {
        return PublicationActions::make();
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        foreach (['title', 'description'] as $field) {
            $data[$field.'_dv'] = $this->record->translate($field, 'dv', fallback: false);
        }

        return $data;
    }
}
