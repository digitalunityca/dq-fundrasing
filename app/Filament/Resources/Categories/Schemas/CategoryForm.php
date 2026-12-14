<?php

namespace App\Filament\Resources\Categories\Schemas;

use App\Actions\Catalogue\SaveCategory;
use App\Enums\Locale;
use App\Filament\Schemas\Components\LocaleFields;
use App\Filament\Schemas\Components\ProductImageUpload;
use App\Models\Category;
use App\Models\CategoryTax;
use App\Models\Flavour;
use App\Models\Tax;
use App\Rules\DistinctName;
use App\Rules\NotTaken;
use App\Support\Money;
use Closure;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Arr;

class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Tabs::make(__('Category'))
                    ->key('category_tabs')
                    ->persistTabInQueryString()
                    ->tabs([
                        Tab::make(__('General'))
                            ->key('general')
                            ->icon(Heroicon::OutlinedSquares2x2)
                            ->schema([
                                LocaleFields::make(fn (Locale $locale): array => [
                                    TextInput::make("name_{$locale->value}")
                                        ->label(__('Name'))
                                        ->helperText(__('Shown on campaign pages in the buyer\'s language.'))
                                        ->placeholder($locale === Locale::French ? 'Gâteaux Blizzard' : 'Blizzard Cakes')
                                        ->required()
                                        ->maxLength(255)
                                        ->regex('/\pL/u')
                                        ->validationMessages(['regex' => __('The name must contain letters.')])
                                        ->rule(fn (?Category $record): NotTaken => NotTaken::categoryName("name_{$locale->value}", $record)),
                                    Textarea::make("description_{$locale->value}")
                                        ->label(__('Description'))
                                        ->rows(3)
                                        ->maxLength(2000),
                                ]),
                                Toggle::make('is_active')
                                    ->label(__('Active'))
                                    ->helperText(__('An inactive category and its designs can\'t be added to new campaigns. Campaigns that already sell them keep them.'))
                                    ->default(true),
                            ]),
                        Tab::make(__('Sizes and prices'))
                            ->key('sizes')
                            ->icon(Heroicon::OutlinedCurrencyDollar)
                            ->schema([
                                Text::make(__('Every design of this category is sold in these sizes, at these prices, in every store.')),
                                self::sizesRepeater(),
                            ]),
                        Tab::make(__('Flavours'))
                            ->key('flavours')
                            ->icon(Heroicon::OutlinedSparkles)
                            ->schema([
                                Select::make('flavour_ids')
                                    ->label(__('Flavours'))
                                    ->helperText(__('Optional. The buyer picks one of these flavours, as for Blizzard cakes.'))
                                    ->multiple()
                                    ->searchable()
                                    ->preload()
                                    ->options(fn (): array => Flavour::query()->orderBy('name_'.app()->getLocale())->pluck('name_'.app()->getLocale(), 'id')->all()),
                            ]),
                        Tab::make(__('Taxes'))
                            ->key('taxes')
                            ->icon(Heroicon::OutlinedReceiptPercent)
                            ->schema([
                                Text::make(__('The taxes added to this category\'s cakes, from the day the order is placed. Leave the end empty for no end. Orders already placed keep their taxes.')),
                                self::taxRulesRepeater(),
                            ]),
                        Tab::make(__('Picture'))
                            ->key('picture')
                            ->icon(Heroicon::OutlinedPhoto)
                            ->schema([ProductImageUpload::make()]),
                    ]),
            ]);
    }

    private static function sizesRepeater(): Repeater
    {
        return Repeater::make('sizes')
            ->hiddenLabel()
            ->label(__('Sizes'))
            ->table([
                TableColumn::make(__('Size (FR)'))->markAsRequired(),
                TableColumn::make(__('Size (EN)'))->markAsRequired(),
                TableColumn::make(__('Servings (FR)')),
                TableColumn::make(__('Servings (EN)')),
                TableColumn::make(__('Price'))->markAsRequired()->width('10rem'),
            ])
            ->schema([
                Hidden::make('id'),
                self::sizeNameInput('name_fr', '8 po rond'),
                self::sizeNameInput('name_en', '8" round'),
                TextInput::make('servings_fr')
                    ->label(__('Servings (FR)'))
                    ->placeholder('8 à 10 personnes')
                    ->maxLength(100),
                TextInput::make('servings_en')
                    ->label(__('Servings (EN)'))
                    ->placeholder('Serves 8 to 10')
                    ->maxLength(100),
                TextInput::make('price')
                    ->label(__('Price'))
                    ->placeholder('39,99')
                    ->suffix('$')
                    ->inputMode('decimal')
                    ->required()
                    ->mutateStateForValidationUsing(fn (mixed $state): mixed => Money::normalize($state))
                    ->rules(['numeric', 'min:0.01', 'max:9999.99', 'decimal:0,2'])
                    ->validationMessages([
                        'numeric' => __('Enter a price, e.g. 39,99.'),
                        'decimal' => __('Enter a price, e.g. 39,99.'),
                        'min' => __('The price must be at least 0,01 $.'),
                        'max' => __('The price can\'t exceed 9 999,99 $.'),
                    ]),
            ])
            ->minItems(1)
            ->maxItems(20)
            ->defaultItems(1)
            ->reorderableWithDragAndDrop()
            ->addActionLabel(__('Add a size'))
            ->validationMessages(['min' => __('Add at least one size.')]);
    }

    private static function taxRulesRepeater(): Repeater
    {
        return Repeater::make('tax_rules')
            ->hiddenLabel()
            ->label(__('Taxes'))
            ->table([
                TableColumn::make(__('Tax'))->markAsRequired(),
                TableColumn::make(__('From'))->markAsRequired()->width('12rem'),
                TableColumn::make(__('Until (optional)'))->width('12rem'),
            ])
            ->schema([
                Select::make('tax_id')
                    ->label(__('Tax'))
                    ->options(fn (): array => Tax::query()->orderBy('position')->get()->mapWithKeys(fn (Tax $tax): array => [$tax->id => $tax->label()])->all())
                    ->required(),
                DatePicker::make('starts_on')
                    ->label(__('From'))
                    ->native(false)
                    ->firstDayOfWeek(7)
                    ->closeOnDateSelection()
                    ->required()
                    ->rule(static function (DatePicker $component): Closure {
                        $repeater = $component->getParentRepeater();
                        $itemKey = (string) str($component->getStatePath())
                            ->after("{$repeater->getStatePath()}.")
                            ->before('.');
                        $items = $repeater->getRawState() ?? [];
                        $earlier = array_slice($items, 0, (int) array_search($itemKey, array_map(strval(...), array_keys($items)), true));

                        return function (string $attribute, mixed $value, Closure $fail) use ($items, $itemKey, $earlier): void {
                            if (SaveCategory::overlapsAnother($items[$itemKey] ?? [], $earlier)) {
                                $fail(__('This tax already applies on some of these days.'));
                            }
                        };
                    }),
                DatePicker::make('ends_on')
                    ->label(__('Until (optional)'))
                    ->native(false)
                    ->firstDayOfWeek(7)
                    ->closeOnDateSelection()
                    ->afterOrEqual('starts_on')
                    ->validationMessages(['after_or_equal' => __('The end can\'t be before the start.')]),
            ])
            ->defaultItems(0)
            ->maxItems(20)
            ->addActionLabel(__('Add a tax'));
    }

    private static function sizeNameInput(string $name, string $placeholder): TextInput
    {
        return TextInput::make($name)
            ->label($name === 'name_fr' ? __('Size (FR)') : __('Size (EN)'))
            ->placeholder($placeholder)
            ->required()
            ->maxLength(100)
            ->rule(static function (TextInput $component) use ($name): DistinctName {
                $repeater = $component->getParentRepeater();
                $itemKey = (string) str($component->getStatePath())
                    ->after("{$repeater->getStatePath()}.")
                    ->before('.');

                return new DistinctName(
                    array_column(Arr::except($repeater->getRawState() ?? [], [$itemKey]), $name),
                    __('Two sizes have the same name.'),
                );
            });
    }

    /**
     * The form state of a category: its sizes in order with their price in
     * dollars, its flavour ids and its tax rules.
     *
     * @return array<string, mixed>
     */
    public static function fillFrom(Category $category): array
    {
        return [
            'sizes' => $category->sizes->map(fn ($size): array => [
                'id' => $size->id,
                'name_fr' => $size->name_fr,
                'name_en' => $size->name_en,
                'servings_fr' => $size->servings_fr,
                'servings_en' => $size->servings_en,
                'price' => Money::toDollars($size->price_cents),
            ])->all(),
            'flavour_ids' => $category->flavours()->pluck('flavours.id')->all(),
            'tax_rules' => $category->taxRules->map(fn (CategoryTax $rule): array => [
                'tax_id' => $rule->tax_id,
                'starts_on' => $rule->starts_on->toDateString(),
                'ends_on' => $rule->ends_on?->toDateString(),
            ])->all(),
        ];
    }
}
