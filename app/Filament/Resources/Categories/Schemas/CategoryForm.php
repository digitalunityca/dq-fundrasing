<?php

namespace App\Filament\Resources\Categories\Schemas;

use App\Enums\Locale;
use App\Filament\Schemas\Components\LocaleFields;
use App\Filament\Schemas\Components\ProductImageUpload;
use App\Models\Category;
use App\Models\Flavour;
use App\Rules\DistinctName;
use App\Rules\UniqueCatalogueName;
use App\Support\Money;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Arr;

class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Group::make()
                    ->columnSpan(['lg' => 2])
                    ->schema([
                        Section::make(__('Category'))
                            ->description(__('Shown on campaign pages in the buyer\'s language.'))
                            ->schema([
                                LocaleFields::make(fn (Locale $locale): array => [
                                    TextInput::make("name_{$locale->value}")
                                        ->label(__('Name'))
                                        ->placeholder($locale === Locale::French ? 'Gâteaux Blizzard' : 'Blizzard Cakes')
                                        ->required()
                                        ->maxLength(255)
                                        ->regex('/\pL/u')
                                        ->validationMessages(['regex' => __('The name must contain letters.')])
                                        ->rule(fn (?Category $record): UniqueCatalogueName => UniqueCatalogueName::category("name_{$locale->value}", $record)),
                                    Textarea::make("description_{$locale->value}")
                                        ->label(__('Description'))
                                        ->rows(3)
                                        ->maxLength(2000),
                                ]),
                            ]),
                    ]),
                Group::make()
                    ->columnSpan(['lg' => 1])
                    ->schema([
                        Section::make(__('Status'))
                            ->schema([
                                Toggle::make('is_active')
                                    ->label(__('Active'))
                                    ->helperText(__('An inactive category and its designs can\'t be added to new campaigns. Campaigns that already sell them keep them.'))
                                    ->default(true),
                            ]),
                        Section::make(__('Picture'))
                            ->schema([ProductImageUpload::make()]),
                        Section::make(__('Flavours'))
                            ->description(__('Optional. The buyer picks one of these flavours, as for Blizzard cakes.'))
                            ->schema([
                                Select::make('flavour_ids')
                                    ->hiddenLabel()
                                    ->label(__('Flavours'))
                                    ->multiple()
                                    ->searchable()
                                    ->preload()
                                    ->options(fn (): array => Flavour::query()->orderBy('name_'.app()->getLocale())->pluck('name_'.app()->getLocale(), 'id')->all()),
                            ]),
                    ]),
                Section::make(__('Sizes and prices'))
                    ->description(__('Every design of this category is sold in these sizes, at these prices, in every store.'))
                    ->columnSpanFull()
                    ->schema([self::sizesRepeater()]),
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
     * dollars, and its flavour ids.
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
        ];
    }
}
