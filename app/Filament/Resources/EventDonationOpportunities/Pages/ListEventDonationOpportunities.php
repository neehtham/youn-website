<?php

namespace App\Filament\Resources\EventDonationOpportunities\Pages;

use App\Filament\Resources\EventDonationOpportunities\EventDonationOpportunityResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListEventDonationOpportunities extends ListRecords
{
    protected static string $resource = EventDonationOpportunityResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
