<?php

namespace App\Filament\Resources\PodcastEpisodes;

use App\Filament\Resources\MediaAssets\MediaAssetResource;
use App\Filament\Resources\PodcastEpisodes\Pages\CreatePodcastEpisode;
use App\Filament\Resources\PodcastEpisodes\Pages\EditPodcastEpisode;
use App\Filament\Resources\PodcastEpisodes\Pages\ListPodcastEpisodes;
use App\Filament\Tables\Publication;
use App\Models\PodcastEpisode;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PodcastEpisodeResource extends Resource
{
    protected static ?string $model = PodcastEpisode::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMicrophone;

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('title')->label('English title')->required()->maxLength(255),
            TextInput::make('title_dv')->label('Dhivehi title')->maxLength(255)->extraInputAttributes(['dir' => 'rtl']),
            Textarea::make('description')->label('English description')->rows(5)->required()->maxLength(10000),
            Textarea::make('description_dv')->label('Dhivehi description')->rows(5)->maxLength(10000)->extraInputAttributes(['dir' => 'rtl']),
            TextInput::make('slug')->required()->maxLength(255)
                ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')->unique(ignoreRecord: true)
                ->disabled(fn (?PodcastEpisode $record) => $record?->published_snapshot !== null),
            Select::make('cover_media_asset_id')->label('Cover image')->relationship('cover', 'alt_text')
                ->required()->searchable()->preload()
                ->hintAction(Action::make('upload')->label('Manage images')->url(MediaAssetResource::getUrl())->openUrlInNewTab()),
            TextInput::make('youtube_url')->label('YouTube URL')->required()->rules(PodcastEpisode::DESTINATIONS['youtube_url']),
            TextInput::make('spotify_url')->label('Spotify URL')->required()->rules(PodcastEpisode::DESTINATIONS['spotify_url']),
            Toggle::make('feedback_enabled')->label('Allow episode feedback')->default(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('updated_at', 'desc')->columns([
            TextColumn::make('title')->searchable()->wrap(),
            Publication::status(),
            TextColumn::make('source_released_at')->label('Original release')->date()->sortable()->placeholder('Manual'),
            TextColumn::make('published_at')->dateTime()->sortable(),
        ])->recordActions([
            EditAction::make(),
            ...Publication::publicLinks(),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPodcastEpisodes::route('/'),
            'create' => CreatePodcastEpisode::route('/create'),
            'edit' => EditPodcastEpisode::route('/{record}/edit'),
        ];
    }
}
