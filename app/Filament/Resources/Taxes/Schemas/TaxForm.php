<?php

namespace App\Filament\Resources\Taxes\Schemas;

use App\Enums\Locale;
use App\Filament\Schemas\Components\LocaleFields;
use App\Models\Tax;
use App\Support\Money;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\Rules\Unique;

class TaxForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Tabs::make(__('Tax'))
                    ->key('tax_tabs')
                    ->persistTabInQueryString()
                    ->tabs([
                        Tab::make(__('General'))
                            ->key('general')
                            ->icon(Heroicon::OutlinedReceiptPercent)
                            ->schema([
                                Text::make(__('Which categories carry this tax, and from when, is set on each category, in its Taxes tab.')),
                                LocaleFields::make(fn (Locale $locale): array => [
                                    TextInput::make("name_{$locale->value}")
                                        ->label(__('Name'))
                                        ->helperText(__('Shown on the cart, the receipt and the emails, followed by the rate.'))
                                        ->placeholder($locale === Locale::French ? 'TVQ' : 'QST')
                                        ->required()
                                        ->maxLength(50)
                                        ->unique(Tax::class, "name_{$locale->value}", ignoreRecord: true, modifyRuleUsing: fn (Unique $rule): Unique => $rule->withoutTrashed())
                                        ->validationMessages(['unique' => __('Another tax has this name.')]),
                                ]),
                                TextInput::make('rate')
                                    ->label(__('Rate'))
                                    ->helperText(__('A new rate applies to orders placed from now on. Orders already placed keep their rate.'))
                                    ->placeholder('9,975')
                                    ->suffix('%')
                                    ->inputMode('decimal')
                                    ->required()
                                    ->mutateStateForValidationUsing(fn (mixed $state): mixed => Money::normalize($state))
                                    ->rules(['numeric', 'decimal:0,3', 'gt:0', 'max:100'])
                                    ->validationMessages([
                                        'numeric' => __('Enter a rate in percent, e.g. 9,975.'),
                                        'decimal' => __('Enter a rate in percent, e.g. 9,975.'),
                                        'gt' => __('Enter a rate in percent, e.g. 9,975.'),
                                        'max' => __('Enter a rate in percent, e.g. 9,975.'),
                                    ]),
                            ]),
                    ]),
            ]);
    }
}
