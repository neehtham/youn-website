<?php

namespace App\Filament\Resources\News\Schemas;

use App\Filament\Forms\ContentEditor;
use App\Models\NewsGalleryItem;
use App\Settings\GeneralSettings;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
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
                ContentEditor::coverAssetField(),
                ContentEditor::coverField(),
                ContentEditor::make('content')->label('English body'),
                TextInput::make('title_dv')->label('Dhivehi title')->maxLength(255)->extraInputAttributes(['dir' => 'rtl']),
                Textarea::make('excerpt_dv')->label('Dhivehi summary')->maxLength(500)->rows(3)
                    ->extraInputAttributes(['dir' => 'rtl'])->columnSpanFull(),
                ContentEditor::make('content_dv')->label('Dhivehi body')->extraAttributes(['dir' => 'rtl']),
                ContentEditor::galleryField()->label('Existing gallery uploads')
                    ->visible(fn ($record): bool => (bool) $record?->getMedia('gallery')
                        ->contains(fn ($media): bool => ! $media->getCustomProperty('managed_news_gallery'))),
                Repeater::make('galleryItems')->label('Story gallery')->relationship()->orderColumn('sort_order')
                    ->mutateRelationshipDataBeforeFillUsing(fn (array $data): array => [
                        ...$data,
                        'alt_text_dv' => data_get($data, 'translations.dv.alt_text'),
                        'caption_dv' => data_get($data, 'translations.dv.caption'),
                    ])
                    ->schema([
                        Select::make('media_asset_id')->label('Library image')->relationship('asset', 'alt_text')->searchable()
                            ->required(fn (?NewsGalleryItem $record): bool => ! $record?->legacy_media_uuid)
                            ->placeholder(fn (?NewsGalleryItem $record): string => $record?->legacy_media_uuid ? 'Keep existing photo' : 'Select an image'),
                        TextInput::make('alt_text')->label('English alternative text')->required()->maxLength(255),
                        TextInput::make('alt_text_dv')->label('Dhivehi alternative text')->required()->maxLength(255)->extraInputAttributes(['dir' => 'rtl']),
                        Textarea::make('caption')->label('English caption')->maxLength(2000)->requiredWith('caption_dv'),
                        Textarea::make('caption_dv')->label('Dhivehi caption')->maxLength(2000)->requiredWith('caption')->extraInputAttributes(['dir' => 'rtl']),
                    ])->columns(2)->defaultItems(0)->reorderableWithButtons()->columnSpanFull(),
                Toggle::make('is_highlighted')->label('Highlight this story')->default(false)->live()
                    ->helperText('Publishing this countdown replaces the currently highlighted story.'),
                DateTimePicker::make('highlight_ends_at')->label('Countdown ends at')->seconds(false)
                    ->timezone(fn (): string => app(GeneralSettings::class)->timezone)
                    ->required(fn (Get $get): bool => (bool) $get('is_highlighted'))->visible(fn (Get $get): bool => (bool) $get('is_highlighted')),
                Toggle::make('feedback_enabled')->label('Allow feedback on this item')->default(false),
                Select::make('event_id')
                    ->relationship('event', 'title')
                    ->label('Related event')->placeholder('Standalone news')->nullable(),
            ]);
    }
}
