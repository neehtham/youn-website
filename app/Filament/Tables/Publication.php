<?php

namespace App\Filament\Tables;

use App\Models\Event;
use App\Models\EventDonationOpportunity;
use App\Models\FundraisingInitiative;
use App\Models\GalleryAlbum;
use App\Models\News;
use App\Models\Page;
use App\Models\PodcastEpisode;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;

class Publication
{
    public static function status(): TextColumn
    {
        return TextColumn::make('publication_status')->label('Status')->badge()
            ->state(fn ($record): string => match (true) {
                $record instanceof News && $record->needs_review => 'Needs review',
                ! $record->isPublished() => 'Draft',
                $record->has_pending_changes => 'Pending changes',
                default => 'Published',
            })
            ->color(fn (string $state): string => match ($state) {
                'Published' => 'success',
                'Pending changes' => 'info',
                'Needs review' => 'warning',
                default => 'gray',
            });
    }

    /** @return list<Action> */
    public static function publicLinks(): array
    {
        return array_map(fn (string $locale): Action => Action::make('view_'.$locale)
            ->label($locale === 'dv' ? 'Dhivehi' : 'English')
            ->visible(fn ($record): bool => $record->isPublished() && filled(data_get($record->published_snapshot, "locales.{$locale}.title"))
                && (! $record instanceof EventDonationOpportunity || ($record->event->isPublished() && ! $record->event->trashed()
                    && filled(data_get($record->event->published_snapshot, "locales.{$locale}.title")))))
            ->url(function (Event|FundraisingInitiative|GalleryAlbum|News|Page|PodcastEpisode $record) use ($locale): string {
                if ($record instanceof FundraisingInitiative) {
                    return $record->publicUrl($locale);
                }
                if ($record instanceof Page && $record->slug === 'podcast') {
                    return route('localized.podcast.index', $locale);
                }

                $route = match (true) {
                    $record instanceof PodcastEpisode => 'podcast.show',
                    $record instanceof News => 'news.show',
                    $record instanceof Event => 'event.show',
                    $record instanceof GalleryAlbum => 'gallery.show',
                    default => 'page.show',
                };

                return route('localized.'.$route, ['locale' => $locale, 'slug' => $record->slug]);
            })
            ->openUrlInNewTab(), ['en', 'dv']);
    }
}
