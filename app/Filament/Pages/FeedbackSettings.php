<?php

namespace App\Filament\Pages;

use App\Settings\FeedbackSettings as Values;
use Filament\Forms\Components\TextInput;

class FeedbackSettings extends SettingsPage
{
    protected static string $settings = Values::class;

    protected function fields(): array
    {
        return [
            TextInput::make('feedback_inbox_email')->label('Feedback inbox')->required()->email()->maxLength(254),
        ];
    }
}
