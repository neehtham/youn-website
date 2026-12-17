<?php

namespace App\Filament\Pages;

use App\Settings\GeneralSettings as Values;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;

class GeneralSettings extends SettingsPage
{
    protected static string $settings = Values::class;

    protected function fields(): array
    {
        $zones = \DateTimeZone::listIdentifiers();

        return [
            Select::make('timezone')->label('Website time zone')->options(array_combine($zones, $zones))
                ->searchable()->required()->rules(['timezone']),
            Section::make('Sections accepting feedback')->columns(2)->schema(
                collect(Values::SECTIONS)->map(fn (string $label, string $key) => Toggle::make('feedback_enabled_sections.'.$key)
                    ->label($label)->rules(['boolean']))->values()->all()
            ),
        ];
    }
}
