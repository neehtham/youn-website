<?php

namespace App\Filament\Resources\MediaAssets;

use App\Filament\Resources\MediaAssets\Pages\ManageMediaAssets;
use App\Models\MediaAsset;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MediaAssetResource extends Resource
{
    protected static ?string $model = MediaAsset::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static ?string $recordTitleAttribute = 'alt_text';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            SpatieMediaLibraryFileUpload::make('asset')->label('Image')->collection('asset')
                ->disk('local')->visibility('private')->image()->acceptedFileTypes(config('filament-editorjs.image_mime_types'))
                ->maxSize(5120)->required()->visibleOn('create')->columnSpanFull(),
            TextInput::make('alt_text')->label('English alternative text')->required()->maxLength(255),
            TextInput::make('alt_text_dv')->label('Dhivehi alternative text')->required()->maxLength(255)->extraInputAttributes(['dir' => 'rtl']),
            Textarea::make('caption')->maxLength(2000)->requiredWith('caption_dv'),
            Textarea::make('caption_dv')->label('Dhivehi caption')->extraInputAttributes(['dir' => 'rtl'])->maxLength(2000)->requiredWith('caption'),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->modifyQueryUsing(fn ($query) => $query->with('usages.usable'))
            ->columns([
                ImageColumn::make('image')->state(fn (MediaAsset $record) => route('media.asset', $record->uuid)),
                TextColumn::make('alt_text')->searchable()->wrap(),
                TextColumn::make('used_by')->label('Used by')->state(fn (MediaAsset $record) => $record->usages
                    ->map(fn ($usage) => $usage->usable?->title.' ('.$usage->state.')')->all())->listWithLineBreaks()->placeholder('Unused'),
            ])
            ->recordActions([
                EditAction::make()->mutateRecordDataUsing(function (array $data, MediaAsset $record): array {
                    foreach (['caption', 'alt_text'] as $field) {
                        $data[$field.'_dv'] = $record->translate($field, 'dv', fallback: false);
                    }

                    return $data;
                }),
                DeleteAction::make()->visible(fn (MediaAsset $record): bool => $record->usages->isEmpty()),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageMediaAssets::route('/')];
    }
}
