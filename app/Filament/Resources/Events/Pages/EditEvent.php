<?php

namespace App\Filament\Resources\Events\Pages;

use App\Filament\Forms\PublicationActions;
use App\Filament\Resources\Events\EventResource;
use Filament\Resources\Pages\EditRecord;

class EditEvent extends EditRecord
{
    protected static string $resource = EventResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        foreach (['title', 'content', 'excerpt', 'location'] as $field) {
            $data[$field.'_dv'] = $this->record->translate($field, 'dv', fallback: false);
        }

        return $data;
    }

    protected function afterSave(): void
    {
        $this->record->markPendingRevision();
    }

    protected function getHeaderActions(): array
    {
        return PublicationActions::make();
    }
}
