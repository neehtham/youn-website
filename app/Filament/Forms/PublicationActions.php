<?php

namespace App\Filament\Forms;

use App\Models\Event;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class PublicationActions
{
    public static function make(): array
    {
        return [
            Action::make('previewEnglish')->label('Preview English')
                ->url(fn ($record) => route('content.preview', [$record->getTable(), $record->id, 'en']))->openUrlInNewTab(),
            Action::make('previewDhivehi')->label('Preview Dhivehi')
                ->url(fn ($record) => route('content.preview', [$record->getTable(), $record->id, 'dv']))->openUrlInNewTab(),
            Action::make('publish')->label('Publish saved draft')->requiresConfirmation()
                ->authorize(fn (): bool => Gate::allows('publish-content'))
                ->action(function ($record): void {
                    try {
                        $record->publish(auth()->user());
                    } catch (ValidationException $exception) {
                        Notification::make()->title('Publication blocked')
                            ->body(implode(' ', $exception->errors()['publication'] ?? []))->danger()->send();

                        return;
                    }
                    Notification::make()->title('Content published')->success()->send();
                }),
            Action::make('unpublish')->color('warning')->requiresConfirmation()
                ->visible(fn ($record): bool => $record->published_snapshot !== null)
                ->authorize(fn (): bool => Gate::allows('publish-content'))
                ->action(fn ($record) => $record->unpublish(auth()->user())),
            DeleteAction::make()
                ->authorize(fn ($record): bool => $record instanceof Event
                    ? $record->canRemove(auth()->user())
                    : $record->published_snapshot === null)
                ->modalDescription(fn ($record): ?string => $record instanceof Event
                    ? 'Linked news will be unpublished and marked for review. News drafts will be kept.'
                    : 'Are you sure you want to delete this draft?'),
        ];
    }
}
