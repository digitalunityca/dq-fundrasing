<?php

namespace App\Filament\Resources\Campaigns\Schemas;

use App\Enums\Locale;
use App\Filament\Schemas\Components\LocaleFields;
use App\Models\Campaign;
use App\Models\CampaignDesign;
use App\Models\Category;
use App\Models\Design;
use App\Models\School;
use App\Models\User;
use App\Rules\CampaignSlug;
use App\Support\Money;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class CampaignForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Group::make()
                    ->columnSpan(['lg' => 2])
                    ->schema([
                        Section::make(__('Campaign'))
                            ->columns(2)
                            ->schema([
                                self::schoolSelect(),
                                TextInput::make('name')
                                    ->label(__('Name'))
                                    ->placeholder(__('Spring :year', ['year' => now()->year + 1]))
                                    ->required()
                                    ->maxLength(255)
                                    ->regex('/\pL/u')
                                    ->validationMessages(['regex' => __('The name must contain letters.')]),
                                self::slugInput()->columnSpanFull(),
                            ]),
                        Section::make(__('Message'))
                            ->description(__('Shown on the campaign page, in the buyer\'s language. Optional.'))
                            ->schema([
                                LocaleFields::make(fn (Locale $locale): array => [
                                    Textarea::make("message_{$locale->value}")
                                        ->hiddenLabel()
                                        ->label(__('Message'))
                                        ->rows(3)
                                        ->maxLength(2000),
                                ]),
                            ]),
                    ]),
                Group::make()
                    ->columnSpan(['lg' => 1])
                    ->schema([
                        Section::make(__('Dates'))
                            ->schema([
                                Grid::make(2)->schema([
                                    self::datePicker('sale_starts_on', __('Sales start')),
                                    self::datePicker('sale_ends_on', __('Sales end'), after: 'sale_starts_on', message: __('Sales must end on or after the day they start.')),
                                    self::datePicker('pickup_starts_on', __('Pickup starts'), after: 'sale_ends_on', message: __('Pickup must start on or after the last day of sales.')),
                                    self::datePicker('pickup_ends_on', __('Pickup ends'), after: 'pickup_starts_on', message: __('Pickup must end on or after the day it starts.')),
                                ]),
                            ]),
                        Section::make(__('School share'))
                            ->schema([
                                TextInput::make('earned_percentage')
                                    ->label(__('Earned percentage'))
                                    ->helperText(__('Of paid sales before tax. Copied from the school, can be changed.'))
                                    ->numeric()
                                    ->minValue(0)
                                    ->maxValue(100)
                                    ->step(0.01)
                                    ->rule('decimal:0,2')
                                    ->suffix('%')
                                    ->required(),
                            ]),
                    ]),
                Section::make(__('Designs'))
                    ->description(__('The cakes sold in this campaign, in display order (drag to reorder), each with the sizes and flavours offered.'))
                    ->columnSpanFull()
                    ->schema([self::designsRepeater()]),
            ]);
    }

    private static function schoolSelect(): Select
    {
        return Select::make('school_id')
            ->label(__('School'))
            ->options(fn (): array => self::schoolOptions())
            ->searchable()
            ->required()
            ->live()
            ->disabled(fn (?Campaign $record): bool => (bool) $record?->isSlugLocked())
            ->dehydrated()
            ->helperText(fn (?Campaign $record): ?string => $record?->isSlugLocked() ? __('Locked: the campaign is published or has student codes.') : null)
            ->afterStateUpdated(function (?string $state, Get $get, Set $set, ?Campaign $record): void {
                $school = School::find($state);

                if ($school === null) {
                    return;
                }

                $set('earned_percentage', $school->default_earned_percentage);

                if (blank($get('slug')) && ! $record?->exists) {
                    $set('slug', Str::limit(Str::slug($school->name), 40, ''));
                }
            });
    }

    private static function slugInput(): TextInput
    {
        return TextInput::make('slug')
            ->label(__('Subdomain'))
            ->prefix('https://')
            ->suffix('.'.config('platform.root_domain'))
            ->placeholder('ecole-laurier')
            ->required()
            ->maxLength(40)
            ->mutateStateForValidationUsing(fn (?string $state): string => Str::lower(trim((string) $state)))
            ->rule(fn (?Campaign $record): CampaignSlug => new CampaignSlug($record))
            ->disabled(fn (?Campaign $record): bool => (bool) $record?->isSlugLocked())
            ->dehydrated()
            ->helperText(fn (?Campaign $record): string => $record?->isSlugLocked()
                ? __('Locked: the QR cards already point to this address.')
                : __('The campaign\'s web address. It is printed on the QR cards and locked once the campaign is published or has codes.'));
    }

    private static function datePicker(string $name, string $label, ?string $after = null, ?string $message = null): DatePicker
    {
        $picker = DatePicker::make($name)
            ->label($label)
            ->native(false)
            ->displayFormat('j M Y')
            ->firstDayOfWeek(7)
            ->closeOnDateSelection()
            ->required();

        if ($after !== null) {
            $picker
                ->minDate(fn (Get $get): ?string => $get($after))
                ->afterOrEqual($after)
                ->validationMessages(['after_or_equal' => $message]);
        }

        return $picker;
    }

    private static function designsRepeater(): Repeater
    {
        return Repeater::make('designs')
            ->hiddenLabel()
            ->label(__('Designs'))
            ->schema([
                Select::make('design_id')
                    ->label(__('Design'))
                    ->options(fn (): array => self::designOptions())
                    ->searchable()
                    ->required()
                    ->distinct()
                    ->validationMessages(['distinct' => __('This design is already in the campaign.')])
                    ->live()
                    ->afterStateUpdated(function (?string $state, Set $set): void {
                        $category = self::categoryOf($state);
                        $set('size_ids', $category?->sizes->modelKeys() ?? []);
                        $set('flavour_ids', $category?->flavours->modelKeys() ?? []);
                    }),
                CheckboxList::make('size_ids')
                    ->label(__('Sizes offered'))
                    ->options(fn (Get $get): array => self::categoryOf($get('design_id'))?->sizes
                        ->mapWithKeys(fn ($size): array => [$size->id => $size->localized('name').' · '.Money::format($size->price_cents)])
                        ->all() ?? [])
                    ->visible(fn (Get $get): bool => filled($get('design_id')))
                    ->required()
                    ->validationMessages(['required' => __('Pick at least one size.')])
                    ->bulkToggleable(),
                CheckboxList::make('flavour_ids')
                    ->label(__('Flavours offered'))
                    ->options(fn (Get $get): array => self::categoryOf($get('design_id'))?->flavours
                        ->sortBy(fn ($flavour): string => (string) $flavour->localized('name'))
                        ->mapWithKeys(fn ($flavour): array => [$flavour->id => $flavour->localized('name')])
                        ->all() ?? [])
                    ->visible(fn (Get $get): bool => (bool) self::categoryOf($get('design_id'))?->flavours->isNotEmpty())
                    ->required(fn (Get $get): bool => (bool) self::categoryOf($get('design_id'))?->flavours->isNotEmpty())
                    ->validationMessages(['required' => __('Pick at least one flavour.')])
                    ->columns(2)
                    ->bulkToggleable(),
            ])
            ->columns(3)
            ->itemLabel(fn (array $state): ?string => Design::find($state['design_id'] ?? null)?->localized('name'))
            ->collapsible()
            ->minItems(1)
            ->maxItems(50)
            ->defaultItems(1)
            ->reorderableWithDragAndDrop()
            ->addActionLabel(__('Add a design'))
            ->validationMessages(['min' => __('Add at least one design.')]);
    }

    /** @return array<string, array<int, string>> designs grouped by category */
    private static function designOptions(): array
    {
        return once(fn (): array => Design::query()
            ->with('category')
            ->whereHas('category')
            ->get()
            ->sortBy(fn (Design $design): string => sprintf('%05d %s', $design->category->position, Str::lower(Str::ascii((string) $design->localized('name')))))
            ->groupBy(fn (Design $design): string => (string) $design->category->localized('name'))
            ->map(fn ($designs): array => $designs->mapWithKeys(fn (Design $design): array => [$design->id => $design->localized('name')])->all())
            ->all());
    }

    private static function categoryOf(int|string|null $designId): ?Category
    {
        if (blank($designId)) {
            return null;
        }

        return once(fn (): ?Category => Design::with(['category.sizes', 'category.flavours'])->find($designId)?->category);
    }

    /** @return array<int, string> */
    private static function schoolOptions(): array
    {
        /** @var User $user */
        $user = auth()->user();

        return School::query()
            ->visibleTo($user)
            ->with('store')
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn (School $school): array => [$school->id => "{$school->name} · {$school->store->name}"])
            ->all();
    }

    /**
     * The form state of a campaign's designs, in display order.
     *
     * @return array<string, mixed>
     */
    public static function fillFrom(Campaign $campaign): array
    {
        return [
            'designs' => $campaign->designs()->with(['sizes', 'flavours'])->get()
                ->map(fn (CampaignDesign $item): array => [
                    'design_id' => $item->design_id,
                    'size_ids' => $item->sizes->modelKeys(),
                    'flavour_ids' => $item->flavours->modelKeys(),
                ])->all(),
        ];
    }
}
