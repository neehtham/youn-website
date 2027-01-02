<?php

namespace App\Filament\Resources\News\Pages;

use App\Filament\Forms\PublicationActions;
use App\Filament\Resources\News\NewsResource;
use Filament\Resources\Pages\EditRecord;

class EditNews extends EditRecord
{
    protected static string $resource = NewsResource::class;

    protected ?bool $hasDatabaseTransactions = true;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        foreach (['title', 'excerpt', 'content'] as $field) {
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
