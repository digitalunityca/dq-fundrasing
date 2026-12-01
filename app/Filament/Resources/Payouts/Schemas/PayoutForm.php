<?php

namespace App\Filament\Resources\Payouts\Schemas;

use App\Enums\CampaignStatus;
use App\Enums\PayoutMethod;
use App\Models\Campaign;
use App\Models\Payout;
use App\Models\User;
use App\Support\Money;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class PayoutForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Tabs::make(__('Payout'))
                    ->key('payout_tabs')
                    ->persistTabInQueryString()
                    ->tabs([
                        self::generalTab(),
                        self::noteTab(),
                    ]),
            ]);
    }

    /** The same fields without tabs, for the modal on a campaign's report. */
    public static function fields(?Campaign $campaign = null): array
    {
        return [
            ...self::generalFields($campaign),
            self::noteField(),
        ];
    }

    private static function generalTab(): Tab
    {
        return Tab::make(__('General'))
            ->key('general')
            ->icon(Heroicon::OutlinedBanknotes)
            ->columns(2)
            ->schema(self::generalFields());
    }

    private static function noteTab(): Tab
    {
        return Tab::make(__('Note'))
            ->key('note')
            ->icon(Heroicon::OutlinedChatBubbleBottomCenterText)
            ->schema([self::noteField()->hiddenLabel()]);
    }

    /** @return list<mixed> */
    private static function generalFields(?Campaign $campaign = null): array
    {
        return [
            Select::make('campaign_id')
                ->label(__('Campaign'))
                ->options(fn (?Payout $record): array => self::campaignOptions($record))
                ->searchable()
                ->required()
                ->live()
                ->afterStateUpdated(function (Set $set, mixed $state, ?Payout $record): void {
                    if ($record === null && filled($state) && ($balance = Campaign::query()->withEarnings()->find($state)?->balanceCents()) > 0) {
                        $set('amount', Money::toDollars($balance));
                    }
                })
                ->helperText(fn (Get $get): ?string => self::balanceHint($get('campaign_id')))
                ->hidden($campaign !== null)
                ->default($campaign?->id)
                ->columnSpanFull(),
            TextInput::make('amount')
                ->label(__('Amount'))
                ->placeholder('250,00')
                ->suffix('$')
                ->inputMode('decimal')
                ->required()
                ->default(fn (): ?string => $campaign !== null && ($balance = Campaign::query()->withEarnings()->find($campaign->id)?->balanceCents()) > 0 ? Money::toDollars($balance) : null)
                ->mutateStateForValidationUsing(fn (mixed $state): mixed => Money::normalize($state))
                ->rules(['numeric', 'gt:0', 'max:1000000', 'decimal:0,2'])
                ->validationMessages([
                    'numeric' => __('Enter an amount, e.g. 250,00.'),
                    'decimal' => __('Enter an amount, e.g. 250,00.'),
                    'gt' => __('The amount must be more than 0 $.'),
                ]),
            DatePicker::make('paid_on')
                ->label(__('Payment date'))
                ->native(false)
                ->default(today())
                ->maxDate(today())
                ->required(),
            Select::make('method')
                ->label(__('Method'))
                ->options(PayoutMethod::class)
                ->default(PayoutMethod::Cheque)
                ->required(),
            TextInput::make('reference')
                ->label(__('Reference'))
                ->helperText(__('Cheque or transfer number.'))
                ->maxLength(100),
        ];
    }

    private static function noteField(): Textarea
    {
        return Textarea::make('note')
            ->label(__('Note'))
            ->rows(4)
            ->maxLength(2000)
            ->columnSpanFull();
    }

    /** Published campaigns of the user's stores, "École Laurier · Printemps 2027". */
    private static function campaignOptions(?Payout $record): array
    {
        /** @var User $user */
        $user = auth()->user();

        return Campaign::query()
            ->visibleTo($user)
            ->where(fn ($query) => $query->where('status', '!=', CampaignStatus::Draft)->when($record, fn ($query) => $query->orWhere('id', $record->campaign_id)))
            ->with('organization')
            ->orderByDesc('sale_starts_on')
            ->get()
            ->mapWithKeys(fn (Campaign $campaign): array => [$campaign->id => "{$campaign->organization?->name} · {$campaign->name}"])
            ->all();
    }

    private static function balanceHint(mixed $campaignId): ?string
    {
        $campaign = filled($campaignId) ? Campaign::query()->withEarnings()->find($campaignId) : null;

        if ($campaign === null) {
            return null;
        }

        return __('Earned: :earned · Already paid: :paid · Balance: :balance', [
            'earned' => Money::format($campaign->earnedCents()),
            'paid' => Money::format($campaign->paidOutCents()),
            'balance' => Money::format($campaign->balanceCents()),
        ]);
    }

    /**
     * The form state of a payout: the amount in dollars, as typed.
     *
     * @return array<string, mixed>
     */
    public static function fillFrom(Payout $payout): array
    {
        return ['amount' => Money::toDollars($payout->amount_cents)];
    }
}
