<?php

namespace App\Filament\Resources\Schools\Schemas;

use App\Models\School;
use App\Models\Store;
use App\Models\User;
use App\Rules\CanadianPhoneNumber;
use App\Rules\ExistingEmailDomain;
use App\Rules\PersonName;
use App\Rules\UniqueSchoolName;
use App\Support\Text;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class SchoolForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Tabs::make(__('School'))
                    ->key('school_tabs')
                    ->persistTabInQueryString()
                    ->tabs([
                        self::generalTab(),
                        self::contactTab(),
                        self::logoTab(),
                    ]),
            ]);
    }

    private static function generalTab(): Tab
    {
        return Tab::make(__('General'))
            ->key('general')
            ->icon(Heroicon::OutlinedAcademicCap)
            ->columns(2)
            ->schema([
                TextInput::make('name')
                    ->label(__('Name'))
                    ->required()
                    ->maxLength(255)
                    ->regex('/\pL/u')
                    ->validationMessages(['regex' => __('The school name must contain letters.')])
                    ->rule(fn (Get $get, ?School $record): UniqueSchoolName => new UniqueSchoolName($get('store_id'), $record))
                    ->columnSpanFull(),
                Select::make('store_id')
                    ->label(__('Store'))
                    ->options(fn (): array => self::storeOptions())
                    ->default(fn (): ?int => count($options = self::storeOptions()) === 1 ? array_key_first($options) : null)
                    ->disabled(fn (?School $record): bool => (bool) $record?->isStoreLocked())
                    ->helperText(fn (?School $record): ?string => $record?->isStoreLocked() ? __('The store can no longer be changed once a campaign exists.') : null)
                    ->required(),
                TextInput::make('default_earned_percentage')
                    ->label(__('Default earned percentage'))
                    ->helperText(__('Copied to each new campaign, where it can be changed.'))
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(100)
                    ->step(0.01)
                    ->rule('decimal:0,2')
                    ->suffix('%')
                    ->default(config('platform.default_school_earned_percentage'))
                    ->required(),
            ]);
    }

    private static function contactTab(): Tab
    {
        return Tab::make(__('Contact'))
            ->key('contact')
            ->icon(Heroicon::OutlinedUser)
            ->columns(2)
            ->schema([
                TextInput::make('contact_name')
                    ->label(__('Contact name'))
                    ->required()
                    ->maxLength(255)
                    ->rule(new PersonName)
                    ->columnSpanFull(),
                TextInput::make('contact_email')
                    ->label(__('Contact email'))
                    ->email()
                    ->mutateStateForValidationUsing(fn (?string $state): ?string => Text::email($state))
                    ->rule(new ExistingEmailDomain)
                    ->maxLength(255),
                TextInput::make('contact_phone')
                    ->label(__('Contact phone'))
                    ->type('tel')
                    ->mask('(999) 999-9999')
                    ->placeholder('(514) 555-0123')
                    ->rule(new CanadianPhoneNumber),
            ]);
    }

    private static function logoTab(): Tab
    {
        return Tab::make(__('Logo'))
            ->key('logo')
            ->icon(Heroicon::OutlinedPhoto)
            ->schema([
                SpatieMediaLibraryFileUpload::make('logo')
                    ->label(__('Logo'))
                    ->hiddenLabel()
                    ->collection('logo')
                    ->required()
                    ->image()
                    ->imageEditor()
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->maxSize(2048)
                    ->helperText(__('JPG, PNG or WebP, 2 MB max.')),
            ]);
    }

    /** @return array<int, string> */
    private static function storeOptions(): array
    {
        /** @var User $user */
        $user = auth()->user();

        return Store::query()->visibleTo($user)->orderBy('name')->pluck('name', 'id')->all();
    }
}
