<?php

namespace App\Filament\Forms;

use App\Models\FundraisingInitiative;
use App\Settings\GeneralSettings;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

class FundraisingForm
{
    public static function configure(Schema $schema, bool $campaign): Schema
    {
        $timezone = app(GeneralSettings::class)->timezone;
        $fields = [
            ...($campaign ? [] : [
                Select::make('event_id')->label('Programme')->relationship('event', 'title', fn ($query) => $query->withoutTrashed())
                    ->required()->searchable()->default(fn (): ?int => request()->integer('event') ?: null)
                    ->disabledOn('edit'),
            ]),
            TextInput::make('title')->label('English title')->required()->maxLength(255),
            TextInput::make('title_dv')->label('Dhivehi title')->maxLength(255)->extraInputAttributes(['dir' => 'rtl']),
            TextInput::make('slug')->required()->maxLength(255)->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                ->rules(fn (Get $get, ?FundraisingInitiative $record): array => [
                    $campaign
                        ? Rule::unique('fundraising_campaigns', 'slug')->ignore($record)
                        : Rule::unique('event_donation_opportunities', 'slug')->where('event_id', $get('event_id'))->ignore($record),
                ])
                ->disabled(fn (?FundraisingInitiative $record): bool => $record?->published_snapshot !== null),
            Select::make('currency')->options(FundraisingInitiative::currencyOptions())->searchable()->default('MVR')
                ->disabled(fn (?FundraisingInitiative $record): bool => $record !== null
                    && ($record->published_snapshot !== null || (float) $record->current_amount_raised > 0)),
            TextInput::make('target_amount')->label('Target amount')->numeric()->minValue(0.01)
                ->rules(array_slice(FundraisingInitiative::AMOUNT_RULES, 1)),
            ...($campaign ? [
                DateTimePicker::make('starts_at')->label('Starts at')->seconds(false)->timezone($timezone),
                DateTimePicker::make('ends_at')->label('Inquiry deadline')->after('starts_at')->seconds(false)->timezone($timezone),
                ContentEditor::make('description')->label('English description'),
                ContentEditor::make('description_dv')->label('Dhivehi description')->extraAttributes(['dir' => 'rtl']),
            ] : [
                DateTimePicker::make('inquiry_deadline_at')->label('Inquiry deadline')->seconds(false)->timezone($timezone),
                Textarea::make('description')->label('English description')->maxLength(12000)->rows(6),
                Textarea::make('description_dv')->label('Dhivehi description')->maxLength(12000)->rows(6)->extraInputAttributes(['dir' => 'rtl']),
            ]),
            ContentEditor::coverAssetField(),
            self::proposal('en', 'English'),
            self::proposal('dv', 'Dhivehi'),
        ];

        if ($campaign) {
            $fields[] = Repeater::make('image_ids')->label('Additional images')
                ->simple(ContentEditor::newAssetSelect('image')->required()->distinct())
                ->defaultItems(0)->reorderableWithButtons()->columnSpanFull();
            $fields[] = Toggle::make('feedback_enabled')->label('Allow campaign feedback')->default(false);
        }

        return $schema->columns(2)->components($fields);
    }

    private static function proposal(string $locale, string $language): RevisionMediaUpload
    {
        return RevisionMediaUpload::make('proposal_'.$locale)->label($language.' proposal')
            ->collection('proposal_'.$locale)->disk('local')->visibility('private')
            ->acceptedFileTypes(['application/pdf'])->maxSize(FundraisingInitiative::MAX_PROPOSAL_KB)->maxFiles(1)
            ->filterMediaUsing(fn (Collection $media): Collection => $media->reject(fn ($file): bool => (bool) $file->getCustomProperty('draft_removed')));
    }
}
