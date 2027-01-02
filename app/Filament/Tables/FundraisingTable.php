<?php

namespace App\Filament\Tables;

use App\Filament\Forms\PublicationActions;
use App\Models\FundraisingInitiative;
use App\Models\FundraisingProgressLog;
use App\Settings\GeneralSettings;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\ValidationException;

class FundraisingTable
{
    public static function configure(Table $table, bool $campaign): Table
    {
        $timezone = app(GeneralSettings::class)->timezone;

        return $table->defaultSort('updated_at', 'desc')->columns([
            TextColumn::make('title')->searchable()->wrap(),
            ...($campaign ? [] : [TextColumn::make('event.title')->label('Programme')->searchable()]),
            Publication::status(),
            TextColumn::make('inquiries')->badge()->state(fn (FundraisingInitiative $record): string => $record->isPublished()
                ? ucfirst($record->publicStatus())
                : ($record->is_open ? 'Open on publication' : 'Closed')),
            TextColumn::make('current_amount_raised')->label('Verified amount')->prefix(fn (FundraisingInitiative $record): string => $record->currency.' '),
            TextColumn::make($campaign ? 'ends_at' : 'inquiry_deadline_at')->label('Draft deadline')->dateTime()->timezone($timezone)->sortable(),
        ])->recordActions([EditAction::make(), ...Publication::publicLinks()]);
    }

    public static function actions(): array
    {
        return [
            Action::make('verifiedAmount')->label('Update verified amount')
                ->authorize(fn (): bool => auth()->user()?->canEditContent() ?? false)
                ->fillForm(fn (FundraisingInitiative $record): array => ['amount' => $record->current_amount_raised])
                ->schema([
                    TextInput::make('amount')->label(fn (FundraisingInitiative $record): string => trim('Verified amount '.$record->currency))
                        ->numeric()->rules(FundraisingInitiative::AMOUNT_RULES)->required(),
                ])
                ->action(function (FundraisingInitiative $record, array $data): void {
                    $record->updateVerifiedAmount(auth()->user(), (string) $data['amount']);
                    Notification::make()->title('Verified amount saved')->success()->send();
                }),
            Action::make('progressHistory')->label('Amount history')->modalSubmitAction(false)
                ->schema([
                    TextEntry::make('history')->hiddenLabel()->listWithLineBreaks()->placeholder('No changes recorded')
                        ->state(fn (FundraisingInitiative $record): array => $record->progressLogs()->with('actor')
                            ->latest('id')->limit(25)->get()->map(fn (FundraisingProgressLog $log): string => sprintf('%s · %s · %s %s → %s',
                                $log->created_at->setTimezone(app(GeneralSettings::class)->timezone)->format('Y-m-d H:i'),
                                $log->actor->name, $log->currency, $log->previous_amount, $log->new_amount))->all()),
                ]),
            Action::make('closeInquiries')->label('Close inquiries')->visible(fn (FundraisingInitiative $record): bool => $record->is_open)
                ->authorize(fn (): bool => auth()->user()?->canEditContent() ?? false)
                ->requiresConfirmation()->action(fn (FundraisingInitiative $record) => $record->setOpen(auth()->user(), false)),
            Action::make('reopenInquiries')->label('Reopen inquiries')->visible(fn (FundraisingInitiative $record): bool => ! $record->is_open)
                ->authorize(fn (): bool => auth()->user()?->canEditContent() ?? false)->action(function (FundraisingInitiative $record): void {
                    try {
                        $record->setOpen(auth()->user(), true);
                    } catch (ValidationException $exception) {
                        Notification::make()->title('Inquiries cannot reopen')->body($exception->getMessage())->danger()->send();
                    }
                }),
            ...PublicationActions::make(),
        ];
    }
}
