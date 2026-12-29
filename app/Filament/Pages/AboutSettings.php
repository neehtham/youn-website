<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Pages\PageResource;
use App\Models\Page;
use App\Settings\AboutSettings as Values;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;

class AboutSettings extends SettingsPage
{
    protected static string $settings = Values::class;

    protected static ?string $title = 'About Us';

    protected function getHeaderActions(): array
    {
        $page = Page::where('slug', 'about')->value('id');

        return [
            Action::make('editPage')->label('Edit About page')->visible((bool) $page)
                ->url(fn () => PageResource::getUrl('edit', ['record' => $page])),
            Action::make('view')->label('View About Us')->url(route('about'))->openUrlInNewTab(),
        ];
    }

    protected function fields(): array
    {
        return [
            Toggle::make('use_published_page')->label('Use the published About page when available')
                ->helperText('When enabled, a published page with the slug “about” takes precedence. Otherwise the website shows the text below.'),
            ...array_map(function (string $locale): Section {
                $attributes = ['dir' => $locale === 'dv' ? 'rtl' : 'ltr', 'lang' => $locale];

                return Section::make($locale === 'en' ? 'English' : 'Dhivehi')->columns(2)->schema([
                    Textarea::make("introduction.$locale")->label('About us')->required()->maxLength(10000)->rows(6)->extraInputAttributes($attributes)->columnSpanFull(),
                    Textarea::make("vision.$locale")->label('Vision')->required()->maxLength(2000)->extraInputAttributes($attributes),
                    Textarea::make("mission.$locale")->label('Mission')->required()->maxLength(2000)->extraInputAttributes($attributes),
                ]);
            }, ['en', 'dv']),
        ];
    }
}
