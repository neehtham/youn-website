<?php

namespace App\Filament\Resources\EventDonationOpportunities\Pages;

use App\Filament\Resources\EventDonationOpportunities\EventDonationOpportunityResource;
use Filament\Resources\Pages\CreateRecord;

class CreateEventDonationOpportunity extends CreateRecord
{
    protected static string $resource = EventDonationOpportunityResource::class;

    protected ?bool $hasDatabaseTransactions = true;
}
