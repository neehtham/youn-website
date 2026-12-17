<?php

namespace App\Filament\Pages;

use App\Settings\ReceiptSettings as Values;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Illuminate\Validation\Rule;

class ReceiptSettings extends SettingsPage
{
    protected static string $settings = Values::class;

    protected function fields(): array
    {
        return [
            Section::make('Receipt issuer')->columns(2)->schema([
                TextInput::make('organization_legal_name')->label('Legal name')->required()->maxLength(255),
                TextInput::make('registration_number')->label('Registration or tax number')->required()->maxLength(100),
                Textarea::make('address')->required()->maxLength(1000)->columnSpanFull(),
                TextInput::make('signatory')->maxLength(255),
                TextInput::make('receipt_number_prefix')->required()->maxLength(24)->regex('/^[A-Za-z0-9_-]+$/'),
                Textarea::make('footer_note')->maxLength(1000)->columnSpanFull(),
            ]),
            Section::make('Payment proof')->schema([
                CheckboxList::make('allowed_proof_mimes')->label('Accepted file formats')->options(Values::PROOF_FORMATS)
                    ->required()->columns(4)->rules(['array', Rule::in(array_keys(Values::PROOF_FORMATS))]),
                TextInput::make('max_proof_size_kb')->label('Maximum file size')->suffix('KB')->required()->integer()->minValue(1)->maxValue(10240),
            ]),
        ];
    }
}
