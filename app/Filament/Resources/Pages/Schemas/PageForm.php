<?php

namespace App\Filament\Resources\Pages\Schemas;

use App\Filament\Forms\ContentEditor;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class PageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')->required()->maxLength(255),
                TextInput::make('slug')->default(fn () => request('intro') === 'podcast' ? 'podcast' : null)->required()->maxLength(255)
                    ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')->unique(ignoreRecord: true)
                    ->disabled(fn ($record): bool => $record?->published_snapshot !== null),
                ContentEditor::coverAssetField(),
                ContentEditor::coverField(),
                ContentEditor::make('content')->label('English body'),
                TextInput::make('title_dv')->label('Dhivehi title')->maxLength(255)->extraInputAttributes(['dir' => 'rtl']),
                ContentEditor::make('content_dv')->label('Dhivehi body')->extraAttributes(['dir' => 'rtl']),
                ContentEditor::galleryField(),
                Toggle::make('feedback_enabled')->label('Allow feedback on this item')->default(false),
            ]);
    }
}
