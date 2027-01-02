<?php

namespace App\Filament\Resources\DonationInquiries;

use App\Filament\Resources\DonationInquiries\Pages\ManageDonationInquiries;
use App\Filament\Tables\VisitorSubmissionsTable;
use App\Models\DonationInquiry;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class DonationInquiryResource extends Resource
{
    protected static ?string $model = DonationInquiry::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static ?string $recordTitleAttribute = 'name';

    public static function canViewAny(): bool
    {
        return auth()->user()?->canEditContent() ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return VisitorSubmissionsTable::configure($table, feedback: false);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageDonationInquiries::route('/'),
        ];
    }
}
