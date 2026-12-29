<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\News\NewsResource;
use App\Filament\Tables\Publication;
use App\Models\News;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LatestNews extends TableWidget
{
    protected int|string|array $columnSpan = 'full';

    protected static bool $isLazy = false;

    public function table(Table $table): Table
    {
        return $table
            ->heading('Recently edited news')
            ->query(News::query()->with('event')->latest('updated_at')->latest('id')->limit(5))
            ->paginated(false)
            ->columns([
                TextColumn::make('title')->wrap()->weight('semibold'),
                Publication::status(),
                TextColumn::make('event.title')->label('Programme')->placeholder('Standalone'),
            ])
            ->headerActions([
                Action::make('allNews')->label('All news')->url(NewsResource::getUrl()),
            ])
            ->recordActions([
                Action::make('edit')->url(fn (News $record): string => NewsResource::getUrl('edit', ['record' => $record])),
                ...Publication::publicLinks(),
            ]);
    }
}
