<?php

namespace App\Filament\Resources\Flavours\Schemas;

use App\Enums\Locale;
use App\Filament\Schemas\Components\LocaleFields;
use App\Filament\Schemas\Components\ProductImageUpload;
use App\Models\Flavour;
use App\Rules\UniqueCatalogueName;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class FlavourForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Tabs::make(__('Flavour'))
                    ->key('flavour_tabs')
                    ->persistTabInQueryString()
                    ->tabs([
                        Tab::make(__('General'))
                            ->key('general')
                            ->icon(Heroicon::OutlinedSparkles)
                            ->schema([
                                LocaleFields::make(fn (Locale $locale): array => [
                                    TextInput::make("name_{$locale->value}")
                                        ->label(__('Name'))
                                        ->helperText(__('Shared library: each category picks its flavours from this list.'))
                                        ->placeholder($locale === Locale::French ? 'Brownie au chocolat' : 'Chocolate Brownie')
                                        ->required()
                                        ->maxLength(255)
                                        ->regex('/\pL/u')
                                        ->validationMessages(['regex' => __('The name must contain letters.')])
                                        ->rule(fn (?Flavour $record): UniqueCatalogueName => UniqueCatalogueName::flavour("name_{$locale->value}", $record)),
                                ]),
                            ]),
                        Tab::make(__('Picture'))
                            ->key('picture')
                            ->icon(Heroicon::OutlinedPhoto)
                            ->schema([
                                Text::make(__('Optional.')),
                                ProductImageUpload::make(),
                            ]),
                    ]),
            ]);
    }
}
