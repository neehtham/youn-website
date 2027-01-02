<?php

namespace App\Filament\Resources\FeedbackSubmissions;

use App\Filament\Resources\FeedbackSubmissions\Pages\ManageFeedbackSubmissions;
use App\Filament\Tables\VisitorSubmissionsTable;
use App\Models\FeedbackSubmission;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class FeedbackSubmissionResource extends Resource
{
    protected static ?string $model = FeedbackSubmission::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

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
        return VisitorSubmissionsTable::configure($table, feedback: true);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageFeedbackSubmissions::route('/'),
        ];
    }
}
