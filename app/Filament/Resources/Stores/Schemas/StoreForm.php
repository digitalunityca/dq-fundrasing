<?php

namespace App\Filament\Resources\Stores\Schemas;

use App\Enums\Locale;
use App\Enums\PaymentGateway;
use App\Enums\Province;
use App\Filament\Schemas\Components\LocaleFields;
use App\Models\PaymentMethod;
use App\Models\Store;
use App\Models\User;
use App\Rules\NotTaken;
use App\Rules\PhoneNumber;
use App\Rules\PostalCode;
use App\Support\Text;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ViewField;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class StoreForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Tabs::make(__('Store'))
                    ->key('store_tabs')
                    ->persistTabInQueryString()
                    ->tabs([
                        self::generalTab(),
                        self::addressTab(),
                        self::hoursTab(),
                        self::paymentMethodsTab(),
                        self::paymentStatusTab(),
                    ]),
            ]);
    }

    private static function generalTab(): Tab
    {
        return Tab::make(__('General'))
            ->key('general')
            ->icon(Heroicon::OutlinedBuildingStorefront)
            ->columns(2)
            ->schema([
                TextInput::make('name')
                    ->label(__('Name'))
                    ->live(onBlur: true)
                    ->placeholder('DQ Saint-Jérôme')
                    ->required()
                    ->maxLength(255)
                    ->regex('/\pL/u')
                    ->validationMessages(['regex' => __('The store name must contain letters.')])
                    ->rule(fn (?Store $record): NotTaken => NotTaken::storeName($record))
                    ->columnSpanFull(),
                TextInput::make('phone')
                    ->label(__('Phone'))
                    ->type('tel')
                    ->mask('(999) 999-9999')
                    ->placeholder('(514) 708-0782')
                    ->required()
                    ->rule(new PhoneNumber),
                TextInput::make('contact_email')
                    ->label(__('Email'))
                    ->email()
                    ->mutateStateForValidationUsing(fn (?string $state): ?string => Text::email($state))
                    ->rule('email:rfc,dns')
                    ->required()
                    ->maxLength(255),
            ]);
    }

    private static function addressTab(): Tab
    {
        return Tab::make(__('Address'))
            ->key('address')
            ->icon(Heroicon::OutlinedMapPin)
            ->columns(6)
            ->schema([
                ViewField::make('address_search')
                    ->label(__('Find the address'))
                    ->view('filament.forms.address-autocomplete')
                    ->viewData(['apiKey' => config('services.google.maps_browser_key')])
                    ->visible(fn (string $operation): bool => $operation !== 'view' && filled(config('services.google.maps_browser_key')))
                    ->dehydrated(false)
                    ->columnSpanFull(),
                TextInput::make('address')
                    ->live(onBlur: true)
                    ->label(__('Street address'))
                    ->placeholder('600 boul. des Laurentides')
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),
                TextInput::make('city')
                    ->live(onBlur: true)
                    ->label(__('City'))
                    ->placeholder('Saint-Jérôme')
                    ->required()
                    ->maxLength(255)
                    ->regex('/\pL/u')
                    ->validationMessages(['regex' => __('The city must contain letters.')])
                    ->columnSpan(['default' => 6, 'sm' => 3]),
                Select::make('province')
                    ->live()
                    ->label(__('Province'))
                    ->options(Province::class)
                    ->default(Province::Quebec->value)
                    ->required()
                    ->native(false)
                    ->columnSpan(['default' => 6, 'sm' => 2]),
                TextInput::make('postal_code')
                    ->live(onBlur: true)
                    ->label(__('Postal code'))
                    ->placeholder('J7Z 4M5')
                    ->required()
                    ->maxLength(7)
                    ->rule(new PostalCode)
                    ->columnSpan(['default' => 6, 'sm' => 1]),
                TextEntry::make('map_preview')
                    ->label(__('Map'))
                    ->state(fn (Get $get): ?string => self::mapUrl($get))
                    ->formatStateUsing(fn (): string => __('Open in Google Maps'))
                    ->url(fn (Get $get): ?string => self::mapUrl($get), shouldOpenInNewTab: true)
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->color('primary')
                    ->placeholder(__('Fill in the address to get the map link.'))
                    ->columnSpanFull(),
            ]);
    }

    private static function hoursTab(): Tab
    {
        return Tab::make(__('Hours and pickup'))
            ->key('hours')
            ->icon(Heroicon::OutlinedClock)
            ->schema([
                LocaleFields::make(fn (Locale $locale): array => [
                    Textarea::make("opening_hours_{$locale->value}")
                        ->label(__('Opening hours'))
                        ->placeholder($locale === Locale::French
                            ? "Lundi – vendredi : 11 h – 22 h\nSamedi – dimanche : 11 h – 23 h"
                            : "Monday – Friday: 11 a.m. – 10 p.m.\nSaturday – Sunday: 11 a.m. – 11 p.m.")
                        ->required()
                        ->rows(3)
                        ->maxLength(1000),
                    Textarea::make("pickup_instructions_{$locale->value}")
                        ->label(__('Pickup instructions'))
                        ->helperText(__('Shown on the campaign page and in the order confirmation.'))
                        ->placeholder($locale === Locale::French
                            ? 'Présentez votre courriel de confirmation au comptoir.'
                            : 'Show your confirmation email at the counter.')
                        ->requiredWith('pickup_instructions_'.($locale === Locale::French ? Locale::English : Locale::French)->value)
                        ->rows(3)
                        ->maxLength(1000),
                ]),
            ]);
    }

    /** The store's one payment method and its keys; only Super Admins see it. */
    private static function paymentMethodsTab(): Tab
    {
        return Tab::make(__('Payment method'))
            ->key('payment-method')
            ->icon(Heroicon::OutlinedCreditCard)
            ->visible(fn (): bool => self::actor()->isSuperAdmin())
            ->columns(2)
            ->schema(function (): array {
                $methods = PaymentMethod::query()->offered()->get();

                return [
                    Select::make('payment_method')
                        ->label(__('Payment method'))
                        ->options($methods->mapWithKeys(fn (PaymentMethod $method): array => [$method->gateway->value => $method->name])->all())
                        ->default($methods->first()?->gateway->value)
                        ->required()
                        ->selectablePlaceholder(false)
                        ->native(false)
                        ->live()
                        ->columnSpanFull(),
                    ...$methods->flatMap(fn (PaymentMethod $method): array => self::credentialFields($method))->all(),
                    self::stripeWebhookUrlEntry(),
                ];
            });
    }

    /**
     * The keys of one method, shown only while it is the chosen one.
     *
     * @return list<TextInput>
     */
    private static function credentialFields(PaymentMethod $method): array
    {
        $gateway = $method->gateway->value;
        $fields = [];

        foreach ($method->gateway->credentialFields() as $key => $field) {
            $fields[] = TextInput::make("payment_credentials.{$gateway}.{$key}")
                ->label($field['label'])
                ->placeholder($field['placeholder'])
                ->password($field['secret'])
                ->revealable($field['secret'])
                ->autocomplete('off')
                ->maxLength(255)
                ->visible(fn (Get $get): bool => $get('payment_method') === $gateway)
                ->required(fn (?Store $record): bool => $field['required'] && blank($record?->paymentLink($method)?->credentials[$key] ?? null))
                ->regex($field['pattern'])
                ->validationMessages(['regex' => $field['message']])
                ->rule(fn (Get $get, ?Store $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get, $record, $method, $gateway, $key): void {
                    $typed = array_filter((array) $get("payment_credentials.{$gateway}"), 'filled');
                    $mismatch = $method->gateway->credentialMismatch($typed + ($record?->paymentLink($method)?->credentials ?? []));

                    if (isset($mismatch[$key])) {
                        $fail($mismatch[$key]);
                    }
                })
                ->helperText(fn (?Store $record): string => trim(self::savedHint($record, $method, $key).' '.($field['help'] ?? '')))
                ->columnSpan($field['required'] ? 1 : 'full');
        }

        return $fields;
    }

    /**
     * The address to paste in Stripe > Developers > Webhooks for this store.
     * It follows APP_URL and PLATFORM_ROOT_DOMAIN, so it differs per environment.
     */
    private static function stripeWebhookUrlEntry(): TextEntry
    {
        return TextEntry::make('stripe_webhook_url')
            ->label(__('Stripe webhook'))
            ->state(fn (?Store $record): string => $record?->exists
                ? route('webhooks.stripe', $record)
                : __('Save the store first to get its webhook address.'))
            ->copyable(fn (?Store $record): bool => (bool) $record?->exists)
            ->helperText(__('In Stripe, add this endpoint and send it the payment_intent.succeeded event, then paste its signing secret above.'))
            ->visible(fn (Get $get): bool => $get('payment_method') === PaymentGateway::Stripe->value)
            ->columnSpanFull();
    }

    /** What a Manager sees instead of the keys. */
    private static function paymentStatusTab(): Tab
    {
        return Tab::make(__('Payments'))
            ->key('payments')
            ->icon(Heroicon::OutlinedCreditCard)
            ->hidden(fn (): bool => self::actor()->isSuperAdmin())
            ->schema([
                TextEntry::make('payment_status')
                    ->hiddenLabel()
                    ->state(fn (?Store $record): string => $record?->acceptsOnlinePayment()
                        ? __('Online payment is set up (:methods).', ['methods' => $record->readyPaymentMethods()->pluck('name')->join(', ')])
                        : __('Online payment is not set up yet. Ask a Super Admin.')),
            ]);
    }

    private static function mapUrl(Get $get): ?string
    {
        $province = $get('province');

        return Store::mapSearchUrlFor(
            $get('name'),
            $get('address'),
            $get('city'),
            $province instanceof Province ? $province->value : $province,
            $get('postal_code'),
        );
    }

    private static function savedHint(?Store $record, PaymentMethod $method, string $key): string
    {
        $value = $record?->paymentLink($method)?->credentials[$key] ?? null;

        return blank($value)
            ? __('Not set yet.')
            : __('Saved key ends with :hint. Leave blank to keep it.', ['hint' => '…'.substr($value, -4)]);
    }

    private static function actor(): User
    {
        /** @var User */
        return auth()->user();
    }
}
