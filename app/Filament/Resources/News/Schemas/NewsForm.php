<?php

namespace App\Filament\Resources\News\Schemas;

use App\Filament\Forms\ContentEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class NewsForm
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
                ContentEditor::coverField(),
                ContentEditor::make('content')->label('English body'),
                TextInput::make('title_dv')->label('Dhivehi title')->maxLength(255)->extraInputAttributes(['dir' => 'rtl']),
                Textarea::make('excerpt_dv')->label('Dhivehi summary')->maxLength(500)->rows(3)
                    ->extraInputAttributes(['dir' => 'rtl'])->columnSpanFull(),
                ContentEditor::make('content_dv')->label('Dhivehi body')->extraAttributes(['dir' => 'rtl']),
                ContentEditor::galleryField(),
                Select::make('event_id')
                    ->relationship('event', 'title')
                    ->label('Related event')->placeholder('Standalone news')->nullable(),
            ]);
    }
}
