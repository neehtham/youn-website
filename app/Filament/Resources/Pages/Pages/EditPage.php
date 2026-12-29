<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Forms\PublicationActions;
use App\Filament\Resources\Pages\PageResource;
use Filament\Resources\Pages\EditRecord;

class EditPage extends EditRecord
{
    protected static string $resource = PageResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        foreach (['title', 'content'] as $field) {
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
