<?php

namespace App\Filament\Resources\Events\Schemas;

use App\Filament\Forms\ContentEditor;
use App\Settings\GeneralSettings;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class EventForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')->required()->maxLength(255),
                TextInput::make('slug')->required()->maxLength(255)
                    ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')->unique(ignoreRecord: true)
                    ->disabled(fn ($record): bool => $record?->published_snapshot !== null),
                Textarea::make('excerpt')->label('Summary')->maxLength(500)->rows(3)->columnSpanFull(),
                DateTimePicker::make('starts_at')->label('Starts at')->seconds(false)->timezone(fn (): string => app(GeneralSettings::class)->timezone),
                DateTimePicker::make('ends_at')->label('Ends at')->seconds(false)->timezone(fn (): string => app(GeneralSettings::class)->timezone)
                    ->afterOrEqual('starts_at')->helperText('Optional'),
                TextInput::make('location')->label('English location')->maxLength(255),
                TextInput::make('location_dv')->label('Dhivehi location')->maxLength(255)->extraInputAttributes(['dir' => 'rtl']),
                ContentEditor::coverAssetField(),
                ContentEditor::coverField(),
                ContentEditor::make('content')->label('English body'),
                TextInput::make('title_dv')->label('Dhivehi title')->maxLength(255)->extraInputAttributes(['dir' => 'rtl']),
                Textarea::make('excerpt_dv')->label('Dhivehi summary')->maxLength(500)->extraInputAttributes(['dir' => 'rtl'])->columnSpanFull(),
                ContentEditor::make('content_dv')->label('Dhivehi body')->extraAttributes(['dir' => 'rtl']),
                ContentEditor::galleryField(),
                Toggle::make('feedback_enabled')->label('Allow feedback on this item')->default(false),
            ]);
    }
}
