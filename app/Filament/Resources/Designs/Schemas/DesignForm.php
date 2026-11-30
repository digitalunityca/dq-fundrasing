<?php

namespace App\Filament\Resources\Designs\Schemas;

use App\Enums\Locale;
use App\Filament\Schemas\Components\LocaleFields;
use App\Filament\Schemas\Components\ProductImageUpload;
use App\Models\Category;
use App\Models\Design;
use App\Rules\UniqueCatalogueName;
use App\Support\Money;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;

class DesignForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Tabs::make(__('Design'))
                    ->key('design_tabs')
                    ->persistTabInQueryString()
                    ->tabs([
                        Tab::make(__('General'))
                            ->key('general')
                            ->icon(Heroicon::OutlinedCake)
                            ->schema([
                                Select::make('category_id')
                                    ->label(__('Category'))
                                    ->helperText(__('The cake the buyer picks. Its sizes, prices and flavours come from its category.'))
                                    ->options(fn (): array => Category::query()->orderBy('position')->pluck('name_'.app()->getLocale(), 'id')->all())
                                    ->required()
                                    ->native(false)
                                    ->live(),
                                Text::make(fn (Get $get): HtmlString => self::sizesSummary($get('category_id')))
                                    ->visible(fn (Get $get): bool => filled($get('category_id'))),
                                LocaleFields::make(fn (Locale $locale): array => [
                                    TextInput::make("name_{$locale->value}")
                                        ->label(__('Name'))
                                        ->placeholder($locale === Locale::French ? 'Arc-en-ciel' : 'Rainbow')
                                        ->required()
                                        ->maxLength(255)
                                        ->regex('/\pL/u')
                                        ->validationMessages(['regex' => __('The name must contain letters.')])
                                        ->rule(fn (Get $get, ?Design $record): UniqueCatalogueName => UniqueCatalogueName::design("name_{$locale->value}", $get('category_id'), $record)),
                                    Textarea::make("description_{$locale->value}")
                                        ->label(__('Description'))
                                        ->rows(3)
                                        ->maxLength(2000),
                                ]),
                                Toggle::make('is_active')
                                    ->label(__('Active'))
                                    ->helperText(__('An inactive design can\'t be added to new campaigns. Campaigns that already sell it keep it.'))
                                    ->default(true),
                            ]),
                        Tab::make(__('Picture'))
                            ->key('picture')
                            ->icon(Heroicon::OutlinedPhoto)
                            ->schema([ProductImageUpload::make()]),
                    ]),
            ]);
    }

    private static function sizesSummary(int|string|null $categoryId): HtmlString
    {
        $sizes = Category::find($categoryId)?->sizes ?? collect();

        if ($sizes->isEmpty()) {
            return new HtmlString(e(__('This category has no sizes yet.')));
        }

        return new HtmlString('<strong>'.e(__('Sizes and prices')).'</strong><br>'.$sizes
            ->map(fn ($size): string => e($size->localized('name').' · '.Money::format($size->price_cents)))
            ->implode('<br>'));
    }
}
