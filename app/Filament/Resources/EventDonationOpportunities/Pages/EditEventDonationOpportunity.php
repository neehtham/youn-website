<?php

namespace App\Filament\Resources\EventDonationOpportunities\Pages;

use App\Filament\Resources\EventDonationOpportunities\EventDonationOpportunityResource;
use App\Filament\Tables\FundraisingTable;
use Filament\Resources\Pages\EditRecord;

class EditEventDonationOpportunity extends EditRecord
{
    protected static string $resource = EventDonationOpportunityResource::class;

    protected ?bool $hasDatabaseTransactions = true;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        foreach (['title', 'description'] as $field) {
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
        return FundraisingTable::actions();
    }
}
