<?php

namespace App\Filament\Pages;

use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Spatie\LaravelSettings\Settings;
use UnitEnum;

abstract class SettingsPage extends Page
{
    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected string $view = 'filament.pages.settings';

    /** @var class-string<Settings> */
    protected static string $settings;

    public array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->canEditContent() ?? false;
    }

    public function mount(): void
    {
        $this->form->fill(app(static::$settings)->toArray());
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components($this->fields());
    }

    abstract protected function fields(): array;

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);
        app(static::$settings)->fill($this->form->getState())->save();
        Notification::make()->title('Settings saved')->success()->send();
    }
}
