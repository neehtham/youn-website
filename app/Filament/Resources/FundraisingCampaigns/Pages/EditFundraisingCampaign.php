<?php

namespace App\Filament\Resources\FundraisingCampaigns\Pages;

use App\Filament\Resources\FundraisingCampaigns\FundraisingCampaignResource;
use App\Filament\Tables\FundraisingTable;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class EditFundraisingCampaign extends EditRecord
{
    protected static string $resource = FundraisingCampaignResource::class;

    protected ?bool $hasDatabaseTransactions = true;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        foreach (['title', 'description'] as $field) {
            $data[$field.'_dv'] = $this->record->translate($field, 'dv', fallback: false);
        }
        $data['image_ids'] = $this->record->imageAssets->modelKeys();

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $record->update(Arr::except($data, ['image_ids']));
        $record->replaceImages($data['image_ids'] ?? []);

        return $record;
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
