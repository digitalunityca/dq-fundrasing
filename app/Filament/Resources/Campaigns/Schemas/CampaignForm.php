<?php

namespace App\Filament\Resources\Campaigns\Schemas;

use App\Enums\Locale;
use App\Filament\Schemas\Components\LocaleFields;
use App\Models\Campaign;
use App\Models\CampaignDesign;
use App\Models\Category;
use App\Models\Design;
use App\Models\Organization;
use App\Models\Store;
use App\Models\User;
use App\Rules\CampaignSlug;
use App\Support\Money;
use App\Support\Storefront;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\Js;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CampaignForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Tabs::make(__('Campaign'))
                    ->key('campaign_tabs')
                    ->persistTabInQueryString()
                    ->tabs([
                        self::generalTab(),
                        self::datesTab(),
                        self::messageTab(),
                        self::logoTab(),
                        self::designsTab(),
                    ]),
            ]);
    }

    /** Optional: without it, the campaign shows its organization's logo. */
    private static function logoTab(): Tab
    {
        return Tab::make(__('Logo'))
            ->key('logo')
            ->icon(Heroicon::OutlinedPhoto)
            ->schema([
                SpatieMediaLibraryFileUpload::make('logo')
                    ->label(__('Campaign logo'))
                    ->collection('logo')
                    ->image()
                    ->imageEditor()
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->maxSize(2048)
                    ->helperText(__('Optional. Without a logo, the campaign shows its organization\'s logo. JPG, PNG or WebP, 2 MB max.')),
            ]);
    }

    private static function generalTab(): Tab
    {
        return Tab::make(__('General'))
            ->key('general')
            ->icon(Heroicon::OutlinedMegaphone)
            ->columns(2)
            ->schema([
                self::organizationSelect(),
                self::storeSelect(),
                TextInput::make('name')
                    ->label(__('Name'))
                    ->placeholder(__('Spring :year', ['year' => now()->year + 1]))
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn (Get $get, Set $set, ?Campaign $record) => self::refreshSlug($get, $set, $record))
                    ->required()
                    ->maxLength(255)
                    ->regex('/\pL/u')
                    ->validationMessages(['regex' => __('The name must contain letters.')]),
                self::slugInput(),
                self::slugFollowsNamesInput(),
                TextInput::make('earned_percentage')
                    ->label(__('Earned percentage'))
                    ->helperText(__('Of paid sales before tax. Copied from the organization, can be changed.'))
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(100)
                    ->step(0.01)
                    ->rule('decimal:0,2')
                    ->suffix('%')
                    ->default(config('platform.default_organization_earned_percentage'))
                    ->required(),
            ]);
    }

    private static function datesTab(): Tab
    {
        return Tab::make(__('Dates'))
            ->key('dates')
            ->icon(Heroicon::OutlinedCalendarDays)
            ->columns(2)
            ->schema([
                self::datePicker('sale_starts_on', __('Sales start')),
                self::datePicker('sale_ends_on', __('Sales end'), after: 'sale_starts_on', message: __('Sales must end on or after the day they start.')),
                self::datePicker('pickup_starts_on', __('Pickup starts'), after: 'sale_ends_on', message: __('Pickup must start on or after the last day of sales.')),
                self::datePicker('pickup_ends_on', __('Pickup ends'), after: 'pickup_starts_on', message: __('Pickup must end on or after the day it starts.')),
            ]);
    }

    private static function messageTab(): Tab
    {
        return Tab::make(__('Message'))
            ->key('message')
            ->icon(Heroicon::OutlinedChatBubbleBottomCenterText)
            ->schema([
                LocaleFields::make(fn (Locale $locale): array => [
                    Textarea::make("message_{$locale->value}")
                        ->label(__('Message'))
                        ->helperText(__('Shown on the campaign page, in the buyer\'s language. Optional.'))
                        ->rows(4)
                        ->maxLength(2000),
                ]),
            ]);
    }

    private static function organizationSelect(): Select
    {
        return Select::make('organization_id')
            ->label(__('Organization'))
            ->options(fn (): array => self::organizationOptions())
            ->searchable()
            ->required()
            ->live()
            ->disabled(fn (?Campaign $record): bool => (bool) $record?->isSlugLocked())
            ->dehydrated()
            ->helperText(fn (?Campaign $record): ?string => $record?->isSlugLocked() ? __('Locked: the campaign has been published.') : null)
            ->afterStateUpdated(function (?string $state, Get $get, Set $set, ?Campaign $record): void {
                $organization = Organization::find($state);

                if ($organization === null) {
                    return;
                }

                $set('earned_percentage', $organization->default_earned_percentage);
                self::refreshSlug($get, $set, $record);
            });
    }

    /**
     * Opens or copies the campaign's public link, built from the address as
     * typed (a draft's link answers once the campaign is published).
     */
    private static function linkAction(string $name): Action
    {
        $urlJs = Js::from(Storefront::route('campaign', ['campaignSlug' => '__slug__'], Storefront::DEFAULT_LOCALE)).".replace('__slug__', \$el.closest('.fi-input-wrp').querySelector('input').value.trim())";

        return Action::make($name)
            ->label($name === 'openLink' ? __('Open link') : __('Copy link'))
            ->icon($name === 'openLink' ? Heroicon::OutlinedArrowTopRightOnSquare : Heroicon::OutlinedClipboardDocument)
            ->color('gray')
            ->tooltip($name === 'openLink' ? __('Open link') : __('Copy link'))
            ->alpineClickHandler($name === 'openLink'
                ? "window.open({$urlJs}, '_blank', 'noopener')"
                : "window.navigator.clipboard.writeText({$urlJs}); \$tooltip(".Js::from(__('Link copied')).', { theme: $store.theme, timeout: 2000 })');
    }

    private static function slugInput(): TextInput
    {
        return TextInput::make('slug')
            ->label(__('Address'))
            ->prefix(config('platform.root_domain').'/campagne/')
            ->placeholder('ecole-laurier-printemps-2027')
            ->suffixActions([self::linkAction('openLink'), self::linkAction('copyLink')])
            ->required()
            ->maxLength(Campaign::SLUG_MAX_LENGTH)
            ->live(onBlur: true)
            ->afterStateUpdated(function (?string $state, Get $get, Set $set, ?Campaign $record): void {
                // Typed by hand: stop following the names. Cleared: follow them again.
                $set('slug_follows_names', blank($state));

                if (blank($state)) {
                    self::refreshSlug($get, $set, $record);
                }
            })
            ->mutateStateForValidationUsing(fn (?string $state): string => Str::lower(trim((string) $state)))
            ->rule(fn (?Campaign $record): CampaignSlug => new CampaignSlug($record))
            ->disabled(fn (?Campaign $record): bool => (bool) $record?->isSlugLocked())
            ->dehydrated()
            ->helperText(fn (?Campaign $record): string => $record?->isSlugLocked()
                ? __('Locked: the campaign has been published and its link may already be shared.')
                : __('Made from the organization and campaign names; you can type your own. It locks when the campaign is published, because its link is shared from then on.'));
    }

    /** Whether the address still follows the names: always on a new campaign, on an existing one only if it was never typed by hand. */
    private static function slugFollowsNamesInput(): Hidden
    {
        return Hidden::make('slug_follows_names')
            ->default(true)
            ->afterStateHydrated(function (Hidden $component, ?Campaign $record): void {
                if ($record?->exists) {
                    $component->state($record->slug === Campaign::suggestSlug($record->organization?->name, $record->name, $record));
                }
            })
            ->dehydrated(false);
    }

    /** Re-derives the address from the organization and campaign names, unless it is locked or was typed by hand. */
    public static function refreshSlug(Get $get, Set $set, ?Campaign $record): void
    {
        if ($record?->isSlugLocked() || ! $get('slug_follows_names')) {
            return;
        }

        $set('slug', Campaign::suggestSlug(Organization::find($get('organization_id'))?->name, $get('name'), $record));
    }

    private static function datePicker(string $name, string $label, ?string $after = null, ?string $message = null): DatePicker
    {
        $picker = DatePicker::make($name)
            ->label($label)
            ->native(false)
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

    /** One block per catalogue category, each listing the designs of that category sold in the campaign. */
    private static function designsTab(): Tab
    {
        return Tab::make(__('Products'))
            ->key('products')
            ->icon(Heroicon::OutlinedCake)
            ->schema(fn (): array => [
                Text::make(__('The cakes sold in this campaign, by category. Within a category, drag to set the display order.')),
                ...self::categories()->map(fn (Category $category): Section => Section::make($category->localized('name'))
                    ->compact()
                    ->collapsible()
                    ->afterHeader([
                        Text::make(fn (Get $get): string => trans_choice(':count product|:count products', $count = count($get(self::designsField($category)) ?? []), ['count' => $count]))
                            ->badge()
                            ->color(fn (Get $get): string => filled($get(self::designsField($category))) ? 'primary' : 'gray'),
                    ])
                    // An inactive category shows only on campaigns that already sell some of its designs.
                    ->visible(fn (Get $get): bool => self::offeredDesigns($category)->isNotEmpty() || filled($get(self::designsField($category))))
                    ->schema([self::designsRepeater($category)]))->all(),
            ]);
    }

    private static function designsRepeater(Category $category): Repeater
    {
        $sizeOptions = $category->sizes
            ->mapWithKeys(fn ($size): array => [$size->id => $size->localized('name').' · '.Money::format($size->price_cents)])
            ->all();
        $flavourOptions = $category->flavours
            ->sortBy(fn ($flavour): string => Str::lower(Str::ascii((string) $flavour->localized('name'))))
            ->mapWithKeys(fn ($flavour): array => [$flavour->id => $flavour->localized('name')])
            ->all();
        $designNames = $category->designs
            ->mapWithKeys(fn (Design $design): array => [$design->id => $design->localized('name')])
            ->all();
        $offeredIds = self::offeredDesigns($category)->modelKeys();
        // Active designs, plus the inactive ones this campaign already sells (kept, marked inactive).
        $designOptions = fn (?Campaign $record): array => collect($designNames)
            ->filter(fn (string $name, int $id): bool => in_array($id, $offeredIds, true) || in_array($id, self::soldDesignIds($record), true))
            ->map(fn (string $name, int $id): string => in_array($id, $offeredIds, true) ? $name : $name.' ('.__('inactive').')')
            ->all();

        return Repeater::make(self::designsField($category))
            ->hiddenLabel()
            ->label($category->localized('name'))
            ->schema([
                Select::make('design_id')
                    ->label(__('Design'))
                    ->options($designOptions)
                    ->required()
                    ->distinct()
                    ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                    ->validationMessages(['distinct' => __('This design is already in the campaign.')])
                    ->native(false)
                    ->live(),
                CheckboxList::make('size_ids')
                    ->label(__('Sizes offered'))
                    ->options($sizeOptions)
                    ->default(array_keys($sizeOptions))
                    ->required()
                    ->validationMessages(['required' => __('Pick at least one size.')])
                    ->bulkToggleable(),
                CheckboxList::make('flavour_ids')
                    ->label(__('Flavours offered'))
                    ->options($flavourOptions)
                    ->default(array_keys($flavourOptions))
                    ->visible($flavourOptions !== [])
                    ->required($flavourOptions !== [])
                    ->validationMessages(['required' => __('Pick at least one flavour.')])
                    ->bulkToggleable(),
            ])
            ->columns(3)
            ->itemLabel(fn (array $state): ?string => $designNames[$state['design_id'] ?? null] ?? null)
            ->collapsible()
            ->collapsed()
            // A new campaign starts with every active design, all sizes and flavours; the Manager removes what isn't sold.
            ->default(self::offeredDesigns($category)->map(fn (Design $design): array => [
                'design_id' => $design->id,
                'size_ids' => array_keys($sizeOptions),
                'flavour_ids' => array_keys($flavourOptions),
            ])->values()->all())
            ->reorderableWithDragAndDrop()
            ->addActionLabel(__('Add a design'));
    }

    /** The form field holding a category's designs, e.g. "designs_3". */
    public static function designsField(Category $category): string
    {
        return "designs_{$category->getKey()}";
    }

    /** @return Collection<int, Design> the designs of a category a new campaign can offer, in catalogue order */
    private static function offeredDesigns(Category $category): Collection
    {
        return $category->designs
            ->filter(fn (Design $design): bool => $design->is_active && $category->is_active)
            ->values();
    }

    /** @return list<int> the designs the campaign already sells */
    private static function soldDesignIds(?Campaign $record): array
    {
        if (! $record?->exists) {
            return [];
        }

        return once(fn (): array => $record->designs()->pluck('design_id')->all());
    }

    /** @return Collection<int, Category> catalogue categories that have designs, in catalogue order */
    private static function categories(): Collection
    {
        return once(fn (): Collection => Category::query()
            ->with(['sizes', 'flavours', 'designs'])
            ->whereHas('designs')
            ->orderBy('position')
            ->orderBy('id')
            ->get());
    }

    /**
     * Turns the per-category blocks into the single ordered design list
     * SaveCampaign expects: categories in catalogue order, designs in the
     * order set within each one.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function mergeDesigns(array $data): array
    {
        $designs = [];

        foreach (self::categories() as $category) {
            array_push($designs, ...array_values($data[self::designsField($category)] ?? []));
            unset($data[self::designsField($category)]);
        }

        if ($designs === []) {
            throw ValidationException::withMessages([
                'data.'.self::designsField(self::categories()->first() ?? new Category) => __('Add at least one design.'),
            ]);
        }

        return $data + ['designs' => $designs];
    }

    /** @return array<int, string> */
    private static function organizationOptions(): array
    {
        /** @var User $user */
        $user = auth()->user();

        return Organization::query()->visibleTo($user)->orderBy('name')->pluck('name', 'id')->all();
    }

    /** The store that makes and sells the cakes; prefilled when the user runs only one. */
    private static function storeSelect(): Select
    {
        return Select::make('store_id')
            ->label(__('Store'))
            ->options(fn (): array => self::storeOptions())
            ->default(fn (): ?int => count(self::storeOptions()) === 1 ? array_key_first(self::storeOptions()) : null)
            ->required()
            ->disabled(fn (?Campaign $record): bool => (bool) $record?->isSlugLocked())
            ->dehydrated()
            ->helperText(fn (?Campaign $record): ?string => $record?->isSlugLocked() ? __('Locked: the campaign has been published.') : null);
    }

    /** @return array<int, string> */
    private static function storeOptions(): array
    {
        /** @var User $user */
        $user = auth()->user();

        return Store::query()->visibleTo($user)->orderBy('name')->pluck('name', 'id')->all();
    }

    /**
     * The form state of a campaign's designs: one ordered list per category.
     *
     * @return array<string, mixed>
     */
    public static function fillFrom(Campaign $campaign): array
    {
        $items = $campaign->designs()->with(['design', 'sizes', 'flavours'])->get();

        return self::categories()->mapWithKeys(fn (Category $category): array => [
            self::designsField($category) => $items
                ->filter(fn (CampaignDesign $item): bool => $item->design?->category_id === $category->getKey())
                ->map(fn (CampaignDesign $item): array => [
                    'design_id' => $item->design_id,
                    'size_ids' => $item->sizes->modelKeys(),
                    'flavour_ids' => $item->flavours->modelKeys(),
                ])->values()->all(),
        ])->all();
    }
}
