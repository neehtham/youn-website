<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\AdministratorAccounts;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->maxLength(255),
            TextInput::make('email')->email()->required()->maxLength(255)->unique(ignoreRecord: true),
            TextInput::make('password')->password()->revealable()->minLength(12)
                ->required(fn (string $operation): bool => $operation === 'create')
                ->dehydrated(fn (?string $state): bool => filled($state)),
            Select::make('role')->options(['admin' => 'Admin', 'super_admin' => 'Super Admin'])->required(),
            Toggle::make('disabled')->label('Disable sign-in'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->searchable(),
            TextColumn::make('email')->searchable(),
            TextColumn::make('role'),
            TextColumn::make('disabled_at')->dateTime()->placeholder('Active'),
        ])->recordActions([
            EditAction::make()->mutateRecordDataUsing(function (array $data, User $record): array {
                unset($data['password']);

                return [...$data, 'disabled' => $record->disabled_at !== null];
            })->using(fn (User $record, array $data): User => static::saveAccount($record, $data)),
            Action::make('removeAccount')->label('Remove account')->color('danger')->requiresConfirmation()
                ->authorize('delete')
                ->action(fn (User $record) => app(AdministratorAccounts::class)->delete($record)),
        ]);
    }

    public static function saveAccount(User $record, array $data): User
    {
        $data['disabled_at'] = ($data['disabled'] ?? false) ? ($record->disabled_at ?? now()) : null;
        unset($data['disabled']);

        return app(AdministratorAccounts::class)->save($record, $data);
    }

    public static function getPages(): array
    {
        return ['index' => ListUsers::route('/')];
    }
}
