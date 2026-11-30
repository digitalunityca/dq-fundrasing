<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Enums\Locale;
use App\Enums\Role;
use App\Models\Store;
use App\Models\User;
use App\Rules\ExistingEmailDomain;
use App\Rules\PersonName;
use App\Rules\UniqueUserEmail;
use App\Support\PasswordPolicy;
use App\Support\Text;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\Rules\Password;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Tabs::make(__('User'))
                    ->key('user_tabs')
                    ->persistTabInQueryString()
                    ->tabs([
                        Tab::make(__('Account'))
                            ->key('account')
                            ->icon(Heroicon::OutlinedUser)
                            ->columns(2)
                            ->schema([
                                TextInput::make('name')
                                    ->label(__('Name'))
                                    ->required()
                                    ->maxLength(255)
                                    ->rule(new PersonName),
                                TextInput::make('email')
                                    ->label(__('Email'))
                                    ->email()
                                    ->mutateStateForValidationUsing(fn (?string $state): ?string => Text::email($state))
                                    ->rule(new ExistingEmailDomain)
                                    ->required()
                                    ->maxLength(255)
                                    ->rule(fn (?User $record): UniqueUserEmail => new UniqueUserEmail($record)),
                                Select::make('locale')
                                    ->label(__('Language'))
                                    ->options(Locale::class)
                                    ->default(Locale::French->value)
                                    ->required(),
                                TextInput::make('password')
                                    ->label(__('Password'))
                                    ->password()
                                    ->revealable()
                                    ->rule(Password::default())
                                    ->required(fn (string $operation): bool => $operation === 'create')
                                    ->helperText(fn (string $operation): string => $operation === 'edit'
                                        ? PasswordPolicy::description().' '.__('Leave blank to keep the current password.')
                                        : PasswordPolicy::description()),
                            ]),
                        Tab::make(__('Access'))
                            ->key('access')
                            ->icon(Heroicon::OutlinedKey)
                            ->columns(2)
                            ->schema([
                                Select::make('role')
                                    ->label(__('Role'))
                                    ->options(Role::class)
                                    ->required()
                                    ->live(),
                                Select::make('stores')
                                    ->label(__('Stores'))
                                    ->options(fn (): array => Store::query()->orderBy('name')->pluck('name', 'id')->all())
                                    ->multiple()
                                    ->maxItems(fn (Get $get): ?int => self::roleOf($get) === Role::StoreStaff ? 1 : null)
                                    ->required(fn (Get $get): bool => in_array(self::roleOf($get), [Role::Manager, Role::StoreStaff], true))
                                    ->hidden(fn (Get $get): bool => in_array(self::roleOf($get), [null, Role::SuperAdmin], true))
                                    ->helperText(fn (Get $get): ?string => match (self::roleOf($get)) {
                                        Role::Manager => __('A manager can run several stores.'),
                                        Role::StoreStaff => __('Store staff work at one store.'),
                                        default => null,
                                    })
                                    ->searchable()
                                    ->preload(),
                            ]),
                    ]),
            ]);
    }

    private static function roleOf(Get $get): ?Role
    {
        $role = $get('role');

        return $role instanceof Role ? $role : Role::tryFrom((string) $role);
    }
}
