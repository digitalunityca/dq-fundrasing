<?php

namespace App\Filament\Resources\Schools\Schemas;

use App\Models\Store;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SchoolForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('School'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label(__('Name'))
                            ->required()
                            ->maxLength(255),
                        Select::make('store_id')
                            ->label(__('Store'))
                            ->options(fn (): array => self::storeOptions())
                            ->default(fn (): ?int => count($options = self::storeOptions()) === 1 ? array_key_first($options) : null)
                            ->required(),
                        TextInput::make('default_earned_percentage')
                            ->label(__('Default earned percentage'))
                            ->helperText(__('Copied to each new campaign, where it can be changed.'))
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->step(0.01)
                            ->suffix('%')
                            ->default(config('platform.default_school_earned_percentage'))
                            ->required(),
                    ]),
                Section::make(__('Contact'))
                    ->columns(3)
                    ->schema([
                        TextInput::make('contact_name')
                            ->label(__('Contact name'))
                            ->maxLength(255),
                        TextInput::make('contact_email')
                            ->label(__('Contact email'))
                            ->email()
                            ->maxLength(255),
                        TextInput::make('contact_phone')
                            ->label(__('Contact phone'))
                            ->tel()
                            ->maxLength(255),
                    ]),
            ]);
    }

    /** @return array<int, string> */
    private static function storeOptions(): array
    {
        /** @var User $user */
        $user = auth()->user();

        return Store::query()->visibleTo($user)->orderBy('name')->pluck('name', 'id')->all();
    }
}
