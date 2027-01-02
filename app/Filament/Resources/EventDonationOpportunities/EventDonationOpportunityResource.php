<?php

namespace App\Filament\Resources\EventDonationOpportunities;

use App\Filament\Forms\FundraisingForm;
use App\Filament\Resources\EventDonationOpportunities\Pages\CreateEventDonationOpportunity;
use App\Filament\Resources\EventDonationOpportunities\Pages\EditEventDonationOpportunity;
use App\Filament\Resources\EventDonationOpportunities\Pages\ListEventDonationOpportunities;
use App\Filament\Tables\FundraisingTable;
use App\Models\EventDonationOpportunity;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class EventDonationOpportunityResource extends Resource
{
    protected static ?string $model = EventDonationOpportunity::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCurrencyDollar;

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return FundraisingForm::configure($schema, campaign: false);
    }

    public static function table(Table $table): Table
    {
        return FundraisingTable::configure($table, campaign: false);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEventDonationOpportunities::route('/'),
            'create' => CreateEventDonationOpportunity::route('/create'),
            'edit' => EditEventDonationOpportunity::route('/{record}/edit'),
        ];
    }
}
