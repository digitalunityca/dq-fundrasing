<?php

namespace App\Filament\Resources\Stores\Schemas;

use App\Enums\Locale;
use App\Enums\Province;
use App\Filament\Schemas\Components\LocaleTabs;
use App\Models\Store;
use App\Models\User;
use App\Rules\PhoneNumber;
use App\Rules\PostalCode;
use App\Rules\UniqueStoreName;
use App\Support\Text;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Text as TextBlock;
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
                        Tab::make(__('General'))
                            ->icon(Heroicon::OutlinedBuildingStorefront)
                            ->columns(2)
                            ->schema([
                                TextInput::make('name')
                                    ->label(__('Name'))
                                    ->placeholder('DQ Saint-Jérôme')
                                    ->required()
                                    ->maxLength(255)
                                    ->regex('/\pL/u')
                                    ->validationMessages(['regex' => __('The store name must contain letters.')])
                                    ->rule(fn (?Store $record): UniqueStoreName => new UniqueStoreName($record))
                                    ->columnSpanFull(),
                                TextInput::make('phone')
                                    ->label(__('Phone'))
                                    ->type('tel')
                                    ->placeholder('514-708-0782')
                                    ->required()
                                    ->maxLength(30)
                                    ->rule(new PhoneNumber),
                                TextInput::make('contact_email')
                                    ->label(__('Email'))
                                    ->helperText(__('Order notices are sent to this address.'))
                                    ->email()
                                    ->mutateStateForValidationUsing(fn (?string $state): ?string => Text::email($state))
                                    ->required()
                                    ->maxLength(255),
                            ]),
                        Tab::make(__('Address'))
                            ->icon(Heroicon::OutlinedMapPin)
                            ->columns(6)
                            ->schema([
                                TextInput::make('address')
                                    ->label(__('Street address'))
                                    ->placeholder('600 boul. des Laurentides')
                                    ->required()
                                    ->maxLength(255)
                                    ->columnSpanFull(),
                                TextInput::make('city')
                                    ->label(__('City'))
                                    ->placeholder('Saint-Jérôme')
                                    ->required()
                                    ->maxLength(255)
                                    ->regex('/\pL/u')
                                    ->validationMessages(['regex' => __('The city must contain letters.')])
                                    ->columnSpan(['default' => 6, 'sm' => 3]),
                                Select::make('province')
                                    ->label(__('Province'))
                                    ->options(Province::class)
                                    ->default(Province::Quebec->value)
                                    ->required()
                                    ->native(false)
                                    ->columnSpan(['default' => 6, 'sm' => 2]),
                                TextInput::make('postal_code')
                                    ->label(__('Postal code'))
                                    ->placeholder('J7Z 4M5')
                                    ->required()
                                    ->maxLength(7)
                                    ->rule(new PostalCode)
                                    ->columnSpan(['default' => 6, 'sm' => 1]),
                                TextInput::make('map_url')
                                    ->label(__('Map link'))
                                    ->helperText(__('Google Maps link shown on the campaign page.'))
                                    ->placeholder('https://maps.app.goo.gl/…')
                                    ->url()
                                    ->maxLength(255)
                                    ->columnSpanFull(),
                            ]),
                        Tab::make(__('Hours and pickup'))
                            ->icon(Heroicon::OutlinedClock)
                            ->schema([
                                TextBlock::make(__('French is required. English falls back to French when left blank.'))
                                    ->color('gray'),
                                LocaleTabs::make(fn (Locale $locale): array => [
                                    Textarea::make("opening_hours_{$locale->value}")
                                        ->label(__('Opening hours'))
                                        ->placeholder($locale === Locale::French
                                            ? "Lundi – vendredi : 11 h – 22 h\nSamedi – dimanche : 11 h – 23 h"
                                            : "Monday – Friday: 11 a.m. – 10 p.m.\nSaturday – Sunday: 11 a.m. – 11 p.m.")
                                        ->required($locale === Locale::French)
                                        ->rows(3)
                                        ->maxLength(1000),
                                    Textarea::make("pickup_instructions_{$locale->value}")
                                        ->label(__('Pickup instructions'))
                                        ->helperText(__('Shown on the campaign page and in the order confirmation.'))
                                        ->placeholder($locale === Locale::French
                                            ? 'Présentez votre courriel de confirmation au comptoir.'
                                            : 'Show your confirmation email at the counter.')
                                        ->rows(3)
                                        ->maxLength(1000),
                                ]),
                            ]),
                        Tab::make(__('Stripe payments'))
                            ->icon(Heroicon::OutlinedCreditCard)
                            ->visible(fn (): bool => self::actor()->isSuperAdmin())
                            ->columns(2)
                            ->schema([
                                TextBlock::make(__('Keys from this store\'s own Stripe account. They are stored encrypted.'))
                                    ->color('gray')
                                    ->columnSpanFull(),
                                TextInput::make('stripe_secret_key')
                                    ->label(__('Secret key'))
                                    ->placeholder('sk_live_…')
                                    ->password()
                                    ->revealable()
                                    ->autocomplete('off')
                                    ->maxLength(255)
                                    ->regex('/^(sk|rk)_(test|live)_[A-Za-z0-9]{10,}$/')
                                    ->validationMessages(['regex' => __('A Stripe secret key starts with sk_test_, sk_live_, rk_test_ or rk_live_.')])
                                    ->dehydrated(fn (?string $state): bool => filled($state))
                                    ->helperText(fn (?Store $record): ?string => self::savedHint($record, 'secret_key')),
                                TextInput::make('stripe_webhook_secret')
                                    ->label(__('Webhook signing secret'))
                                    ->placeholder('whsec_…')
                                    ->password()
                                    ->revealable()
                                    ->autocomplete('off')
                                    ->maxLength(255)
                                    ->regex('/^whsec_[A-Za-z0-9]{10,}$/')
                                    ->validationMessages(['regex' => __('A Stripe webhook secret starts with whsec_.')])
                                    ->dehydrated(fn (?string $state): bool => filled($state))
                                    ->helperText(fn (?Store $record): ?string => self::savedHint($record, 'webhook_secret')),
                            ]),
                        Tab::make(__('Payments'))
                            ->icon(Heroicon::OutlinedCreditCard)
                            ->hidden(fn (): bool => self::actor()->isSuperAdmin())
                            ->schema([
                                TextEntry::make('stripe_status')
                                    ->hiddenLabel()
                                    ->state(fn (?Store $record): string => $record?->hasStripeCredentials()
                                        ? __('Online payment is set up.')
                                        : __('Online payment is not set up yet. Ask a Super Admin.')),
                            ]),
                    ]),
            ]);
    }

    private static function savedHint(?Store $record, string $key): string
    {
        $hint = $record?->credentialHint($key);

        return $hint === null
            ? __('Not set yet.')
            : __('Saved key ends with :hint. Leave blank to keep it.', ['hint' => $hint]);
    }

    private static function actor(): User
    {
        /** @var User */
        return auth()->user();
    }
}
