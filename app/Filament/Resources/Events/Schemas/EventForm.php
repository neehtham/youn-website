<?php

namespace App\Filament\Resources\Events\Schemas;

use App\Filament\Forms\ContentEditor;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class EventForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')->required()->maxLength(255),
                TextInput::make('slug')->required()->maxLength(255)
                    ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')->unique(ignoreRecord: true),
                Textarea::make('excerpt')->label('Summary')->maxLength(500)->rows(3)->columnSpanFull(),
                ContentEditor::coverField(),
                ContentEditor::make('content'),
                ContentEditor::galleryField(),
                DateTimePicker::make('published_verified_at')->label('Publish at')
                    ->helperText('Leave blank to keep this content private.'),
            ]);
    }
}
