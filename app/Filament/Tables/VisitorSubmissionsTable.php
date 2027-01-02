<?php

namespace App\Filament\Tables;

use App\Models\DonationInquiry;
use App\Models\FeedbackSubmission;
use App\Models\VisitorSubmission;
use App\Settings\GeneralSettings;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Infolists\Components\TextEntry;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class VisitorSubmissionsTable
{
    public static function configure(Table $table, bool $feedback): Table
    {
        $timezone = app(GeneralSettings::class)->timezone;
        $source = $feedback ? 'section_key' : 'type';

        return $table->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Submitted')->dateTime()->timezone($timezone)->sortable(),
                TextColumn::make($source)->label($feedback ? 'Section' : 'Type')->badge()
                    ->formatStateUsing(fn (string $state): string => $feedback ? $state : (DonationInquiry::TYPES[$state] ?? $state)),
                ...($feedback ? [] : [TextColumn::make('initiative_title')->label('Initiative')->searchable()->wrap()]),
                TextColumn::make('name')->description(fn (VisitorSubmission $record): string => $record->email)->searchable(['name', 'email']),
                TextColumn::make('locale')->label('Language'),
                TextColumn::make('status')->badge()->color(fn (string $state): string => $state === 'open' ? 'warning' : 'success'),
                TextColumn::make('delivery')->badge()
                    ->state(fn (VisitorSubmission $record): string => $record->email_error ? 'Failed' : ($record->email_sent_at ? 'Sent' : 'Pending'))
                    ->color(fn (string $state): string => $state === 'Failed' ? 'danger' : 'gray'),
            ])
            ->filters([
                ...($feedback ? [
                    SelectFilter::make('section_key')->label('Section')->options([...GeneralSettings::SECTIONS, 'pages' => 'Pages']),
                    SelectFilter::make('source_url')->label('Source page')->searchable()
                        ->options(fn (): array => FeedbackSubmission::query()->distinct()->orderBy('source_url')->pluck('source_url', 'source_url')->all()),
                ] : [SelectFilter::make('type')->options(DonationInquiry::TYPES)]),
                SelectFilter::make('locale')->label('Language')->options(['en' => 'English', 'dv' => 'Dhivehi']),
                SelectFilter::make('status')->options(['open' => 'Open', 'resolved' => 'Resolved']),
                Filter::make('submitted')->schema([DatePicker::make('date')->label('Submitted on')])
                    ->query(function (Builder $query, array $data) use ($timezone): Builder {
                        if (blank($data['date'])) {
                            return $query;
                        }
                        $start = CarbonImmutable::parse($data['date'], $timezone)->startOfDay();

                        return $query->where('created_at', '>=', $start->setTimezone(config('app.timezone')))
                            ->where('created_at', '<', $start->addDay()->setTimezone(config('app.timezone')));
                    }),
            ])
            ->recordActions([
                ViewAction::make()->schema([
                    TextEntry::make($source)->label($feedback ? 'Section' : 'Type'),
                    ...($feedback ? [TextEntry::make('source_url')->label('Source page')] : [
                        TextEntry::make('initiative_title')->label('Initiative')->placeholder('General donation'),
                        TextEntry::make('event_title')->label('Programme')->placeholder('—'),
                        TextEntry::make('fundraising_campaign_id')->label('Campaign ID')->visible(fn (DonationInquiry $record): bool => $record->fundraising_campaign_id !== null),
                        TextEntry::make('event_donation_opportunity_id')->label('Opportunity ID')->visible(fn (DonationInquiry $record): bool => $record->event_donation_opportunity_id !== null),
                    ]),
                    TextEntry::make('name'), TextEntry::make('email'),
                    TextEntry::make('created_at')->label('Submitted')->dateTime()->timezone($timezone),
                    TextEntry::make('locale')->label('Language'),
                    TextEntry::make('message')->columnSpanFull()->extraAttributes(['dir' => 'auto']),
                    TextEntry::make('email_sent_at')->dateTime()->timezone($timezone)->placeholder('Not sent'),
                    TextEntry::make('email_error')->label('Delivery error')->placeholder('None'),
                ]),
                Action::make('resolve')->visible(fn (VisitorSubmission $record): bool => $record->status === 'open')
                    ->action(fn (VisitorSubmission $record) => $record->setResolved(auth()->user(), true)),
                Action::make('reopen')->visible(fn (VisitorSubmission $record): bool => $record->status === 'resolved')
                    ->action(fn (VisitorSubmission $record) => $record->setResolved(auth()->user(), false)),
            ]);
    }
}
