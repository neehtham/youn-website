<?php

namespace App\Filament\Resources\FundraisingCampaigns;

use App\Filament\Forms\FundraisingForm;
use App\Filament\Resources\FundraisingCampaigns\Pages\CreateFundraisingCampaign;
use App\Filament\Resources\FundraisingCampaigns\Pages\EditFundraisingCampaign;
use App\Filament\Resources\FundraisingCampaigns\Pages\ListFundraisingCampaigns;
use App\Filament\Tables\FundraisingTable;
use App\Models\FundraisingCampaign;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class FundraisingCampaignResource extends Resource
{
    protected static ?string $model = FundraisingCampaign::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCurrencyDollar;

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return FundraisingForm::configure($schema, campaign: true);
    }

    public static function table(Table $table): Table
    {
        return FundraisingTable::configure($table, campaign: true);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFundraisingCampaigns::route('/'),
            'create' => CreateFundraisingCampaign::route('/create'),
            'edit' => EditFundraisingCampaign::route('/{record}/edit'),
        ];
    }
}
