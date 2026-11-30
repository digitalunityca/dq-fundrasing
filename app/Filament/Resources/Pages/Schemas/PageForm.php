<?php

namespace App\Filament\Resources\Pages\Schemas;

use App\Enums\Locale;
use App\Filament\Schemas\Components\LocaleFields;
use App\Models\Page;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Tabs::make(__('Page'))
                    ->key('page_tabs')
                    ->persistTabInQueryString()
                    ->tabs([
                        Tab::make(__('Content'))
                            ->key('content')
                            ->icon(Heroicon::OutlinedDocumentText)
                            ->schema([
                                LocaleFields::make(fn (Locale $locale): array => [
                                    TextInput::make("title_{$locale->value}")
                                        ->label(__('Title'))
                                        ->placeholder($locale === Locale::French ? 'Politique de vente' : 'Sales policy')
                                        ->required()
                                        ->maxLength(255)
                                        ->live(onBlur: true)
                                        ->afterStateUpdated(function (Get $get, Set $set, ?string $state) use ($locale): void {
                                            if (blank($get("slug_{$locale->value}"))) {
                                                $set("slug_{$locale->value}", Str::slug((string) $state));
                                            }
                                        }),
                                    TextInput::make("slug_{$locale->value}")
                                        ->label(__('Address'))
                                        ->prefix('…/')
                                        ->helperText(__('Lowercase letters, digits and hyphens, e.g. :example.', ['example' => $locale === Locale::French ? 'politique' : 'policy']))
                                        ->required()
                                        ->maxLength(100)
                                        ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                                        ->notIn(Page::RESERVED_SLUGS)
                                        ->rule(fn (?Page $record) => Rule::unique('pages', 'slug_fr')->ignore($record))
                                        ->rule(fn (?Page $record) => Rule::unique('pages', 'slug_en')->ignore($record))
                                        ->different($locale === Locale::French ? 'slug_en' : 'slug_fr')
                                        ->validationMessages([
                                            'regex' => __('Use lowercase letters, digits and hyphens only.'),
                                            'not_in' => __('This address is used by the storefront.'),
                                            'unique' => __('Another page already uses this address.'),
                                            'different' => __('The French and English addresses must differ.'),
                                        ]),
                                    RichEditor::make("body_{$locale->value}")
                                        ->label(__('Content'))
                                        ->required()
                                        ->toolbarButtons([
                                            ['bold', 'italic', 'underline', 'link'],
                                            ['h2', 'h3'],
                                            ['bulletList', 'orderedList', 'blockquote'],
                                            ['undo', 'redo'],
                                        ]),
                                ]),
                                Toggle::make('is_active')
                                    ->label(__('Active'))
                                    ->helperText(__('Active pages are linked in the footer of every storefront, in the order of the list.'))
                                    ->default(true),
                            ]),
                    ]),
            ]);
    }
}
