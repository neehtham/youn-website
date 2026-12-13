<?php

namespace App\Filament\Resources\News\Schemas;

use App\Filament\Forms\ContentEditor;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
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
                    ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')->unique(ignoreRecord: true),
                ContentEditor::coverField(),
                ContentEditor::make('content'),
                ContentEditor::galleryField(),
                Select::make('event_id')
                    ->relationship('event', 'title')
                    ->required(),
                DateTimePicker::make('published_verified_at')->label('Publish at')
                    ->helperText('Leave blank to keep this content private.'),
            ]);
    }
}
