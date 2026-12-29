<?php

namespace App\Filament\Pages;

use App\Settings\WebsiteSettings as Values;
use Closure;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class WebsiteSettings extends SettingsPage
{
    protected static string $settings = Values::class;

    protected function fields(): array
    {
        $platforms = array_keys(Values::PLATFORMS);
        $rtl = ['dir' => 'rtl', 'lang' => 'dv'];

        return [
            Section::make('Website identity')->columns(2)->schema([
                TextInput::make('name.en')->label('Organization name')->required()->maxLength(100),
                TextInput::make('name.dv')->label('Dhivehi name')->required()->maxLength(100)->extraInputAttributes($rtl),
                FileUpload::make('logo')->label('Main logo')->columnSpanFull()
                    ->helperText('PNG, JPEG or WebP up to 2 MB. Remove the upload to restore the original header and footer logos.')
                    ->disk('local')->directory('site-logos')->visibility('private')->image()
                    ->acceptedFileTypes(Values::LOGO_TYPES)->maxSize(2048)->rules(['image'])
                    ->preventFilePathTampering(allowFilePathUsing: fn (string $file): bool => $file === app(Values::class)->logo)
                    ->getUploadedFileUsing(fn (string $file): array => [
                        'name' => basename($file),
                        'size' => Storage::disk('local')->size($file),
                        'type' => Storage::disk('local')->mimeType($file),
                        'url' => app(Values::class)->logoUrl(),
                    ]),
            ]),
            Section::make('Public contact details')->columns(2)->schema([
                TextInput::make('contact_email')->label('Public email')->email()->required()->maxLength(254),
                TextInput::make('phone')->tel()->maxLength(32)->regex('/^\+?[0-9][0-9 ()-]{4,30}[0-9]$/'),
                Textarea::make('address.en')->label('Address')->maxLength(500)->requiredWith('address.dv'),
                Textarea::make('address.dv')->label('Dhivehi address')->maxLength(500)->requiredWith('address.en')->extraInputAttributes($rtl),
            ]),
            Section::make('Social profiles')->schema([
                TextInput::make('social_handle')->label('Display handle')->placeholder('@youthunionmv')->maxLength(100),
                Repeater::make('socials')->hiddenLabel()->defaultItems(0)->maxItems(count($platforms))
                    ->addActionLabel('Add social profile')->columns(3)->schema([
                        Select::make('platform')->options(array_combine($platforms, $platforms))->required()->distinct(),
                        TextInput::make('url')->label('Profile URL')->required()->rules(['url:http,https'])->maxLength(2048)->columnSpan(2),
                    ]),
            ]),
            Section::make('Footer links')->description('Use a website address or a path such as /News. Links to public sections follow the visitor’s language.')->schema([
                Repeater::make('links')->hiddenLabel()->defaultItems(0)->maxItems(20)->addActionLabel('Add link')->columns(2)
                    ->schema([
                        TextInput::make('label.en')->label('English label')->required()->maxLength(100),
                        TextInput::make('label.dv')->label('Dhivehi label')->required()->maxLength(100)->extraInputAttributes($rtl),
                        TextInput::make('url')->label('Destination')->required()->columnSpanFull()->maxLength(2048)
                            ->rules([fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                                if (! is_string($value) || (! Str::isUrl($value, ['http', 'https']) && ! preg_match('~^/(?!/)[^\s\\\\]*$~D', $value))) {
                                    $fail('Enter an HTTP or HTTPS URL, or a site path starting with a single slash.');
                                }
                            }]),
                    ]),
            ]),
        ];
    }

    public function save(): void
    {
        $settings = app(Values::class);
        $previous = $settings->logo;
        parent::save();
        if ($previous && $previous !== $settings->logo) {
            Storage::disk('local')->delete($previous);
        }
    }
}
