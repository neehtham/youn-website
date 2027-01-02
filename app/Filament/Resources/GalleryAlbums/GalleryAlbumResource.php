<?php

namespace App\Filament\Resources\GalleryAlbums;

use App\Filament\Forms\ContentEditor;
use App\Filament\Resources\GalleryAlbums\Pages\CreateGalleryAlbum;
use App\Filament\Resources\GalleryAlbums\Pages\EditGalleryAlbum;
use App\Filament\Resources\GalleryAlbums\Pages\ListGalleryAlbums;
use App\Filament\Tables\Publication;
use App\Models\GalleryAlbum;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class GalleryAlbumResource extends Resource
{
    protected static ?string $model = GalleryAlbum::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')->label('English title')->required()->maxLength(255),
            TextInput::make('title_dv')->label('Dhivehi title')->maxLength(255)->extraInputAttributes(['dir' => 'rtl']),
            Textarea::make('description')->label('English description')->maxLength(10000),
            Textarea::make('description_dv')->label('Dhivehi description')->maxLength(10000)->extraInputAttributes(['dir' => 'rtl']),
            TextInput::make('slug')->required()->maxLength(255)
                ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')->unique(ignoreRecord: true)
                ->disabled(fn (?GalleryAlbum $record): bool => $record?->published_snapshot !== null),
            DatePicker::make('album_date'),
            ContentEditor::coverAssetField(),
            Toggle::make('feedback_enabled')->label('Allow album feedback')->default(false),
            Repeater::make('image_ids')->label('Album images')->simple(ContentEditor::newAssetSelect('image')->required()->distinct())
                ->defaultItems(0)->reorderableWithButtons()->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('updated_at', 'desc')->columns([
            TextColumn::make('title')->searchable(),
            TextColumn::make('album_date')->date()->sortable(),
            Publication::status(),
        ])->recordActions([EditAction::make(), ...Publication::publicLinks()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGalleryAlbums::route('/'),
            'create' => CreateGalleryAlbum::route('/create'),
            'edit' => EditGalleryAlbum::route('/{record}/edit'),
        ];
    }
}
