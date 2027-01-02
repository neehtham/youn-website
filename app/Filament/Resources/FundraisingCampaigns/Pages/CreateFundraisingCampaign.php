<?php

namespace App\Filament\Resources\FundraisingCampaigns\Pages;

use App\Filament\Resources\FundraisingCampaigns\FundraisingCampaignResource;
use App\Models\FundraisingCampaign;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Arr;

class CreateFundraisingCampaign extends CreateRecord
{
    protected static string $resource = FundraisingCampaignResource::class;

    protected ?bool $hasDatabaseTransactions = true;

    protected function handleRecordCreation(array $data): FundraisingCampaign
    {
        $campaign = FundraisingCampaign::create(Arr::except($data, ['image_ids']));
        $campaign->replaceImages($data['image_ids'] ?? []);

        return $campaign;
    }
}
