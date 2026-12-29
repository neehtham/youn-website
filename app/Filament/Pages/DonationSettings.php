<?php

namespace App\Filament\Pages;

use App\Settings\DonationSettings as Values;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;

class DonationSettings extends SettingsPage
{
    protected static string $settings = Values::class;

    protected function fields(): array
    {
        return [
            TextInput::make('donations_inbox_email')->label('Private donations inbox')->email()->required()->maxLength(254),
            ...array_map(function (string $locale) {
                $attributes = ['dir' => $locale === 'dv' ? 'rtl' : 'ltr', 'lang' => $locale];
                $other = $locale === 'dv' ? 'en' : 'dv';

                return Section::make($locale === 'en' ? 'English' : 'Dhivehi')->columns(2)->schema([
                    TextInput::make("account_holder_name.$locale")->label('Account holder')->required()->maxLength(255)->extraInputAttributes($attributes),
                    TextInput::make("bank_name.$locale")->label('Bank name')->required()->maxLength(255)->extraInputAttributes($attributes),
                    TextInput::make("account_number.$locale")->label('MVR account number')->required()->maxLength(64)
                        ->regex('/^[A-Za-z0-9][A-Za-z0-9 -]*$/')->same("account_number.$other"),
                    TextInput::make("usd_account_number.$locale")->label('USD account number')->maxLength(64)
                        ->regex('/^[A-Za-z0-9][A-Za-z0-9 -]*$/')->same("usd_account_number.$other")->requiredWith("usd_account_number.$other"),
                    TextInput::make("branch_routing.$locale")->label('Branch or routing details')->maxLength(255)
                        ->requiredWith("branch_routing.$other")->extraInputAttributes($attributes)->columnSpanFull(),
                    Textarea::make("payment_instructions.$locale")->label('Payment instructions')->maxLength(2000)
                        ->requiredWith("payment_instructions.$other")->extraInputAttributes($attributes),
                    Textarea::make("inquiry_response_time_text.$locale")->label('Inquiry response time')->required()->maxLength(500)->extraInputAttributes($attributes),
                ]);
            }, ['en', 'dv']),
        ];
    }
}
