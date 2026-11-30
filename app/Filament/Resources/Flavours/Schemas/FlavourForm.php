<?php

namespace App\Filament\Resources\Flavours\Schemas;

use App\Enums\Locale;
use App\Filament\Schemas\Components\LocaleFields;
use App\Filament\Schemas\Components\ProductImageUpload;
use App\Models\Flavour;
use App\Rules\UniqueCatalogueName;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class FlavourForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Group::make()
                    ->columnSpan(['lg' => 2])
                    ->schema([
                        Section::make(__('Flavour'))
                            ->description(__('Shared library: each category picks its flavours from this list.'))
                            ->schema([
                                LocaleFields::make(fn (Locale $locale): array => [
                                    TextInput::make("name_{$locale->value}")
                                        ->label(__('Name'))
                                        ->placeholder($locale === Locale::French ? 'Brownie au chocolat' : 'Chocolate Brownie')
                                        ->required()
                                        ->maxLength(255)
                                        ->regex('/\pL/u')
                                        ->validationMessages(['regex' => __('The name must contain letters.')])
                                        ->rule(fn (?Flavour $record): UniqueCatalogueName => UniqueCatalogueName::flavour("name_{$locale->value}", $record)),
                                ]),
                            ]),
                    ]),
                Group::make()
                    ->columnSpan(['lg' => 1])
                    ->schema([
                        Section::make(__('Picture'))
                            ->description(__('Optional.'))
                            ->schema([ProductImageUpload::make()]),
                    ]),
            ]);
    }
}
