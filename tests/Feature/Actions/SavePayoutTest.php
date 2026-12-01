<?php

use App\Actions\Payouts\SavePayout;
use App\Actions\SyncRolesAndPermissions;
use App\Enums\CampaignStatus;
use App\Enums\PayoutMethod;
use App\Enums\Role;
use App\Models\Campaign;
use App\Models\Order;
use App\Models\Organization;
use App\Models\Payout;
use App\Models\Store;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    SyncRolesAndPermissions::run();
    $this->store = Store::factory()->create();
    $this->manager = User::factory()->create()->assignRole(Role::Manager);
    $this->manager->stores()->attach($this->store);

    // Sales ended yesterday; 2 × 100 $ paid at 20 % = 40 $ earned.
    $this->campaign = Campaign::factory()->for($this->store)->for(Organization::factory())->create([
        'status' => CampaignStatus::Scheduled,
        'sale_starts_on' => today()->subWeeks(2),
        'sale_ends_on' => today()->subDay(),
        'earned_percentage' => 20,
    ]);
    Order::factory()->paid()->count(2)->create(['campaign_id' => $this->campaign->id, 'subtotal_cents' => 10000, 'total_cents' => 10000]);
});

function payoutData(array $overrides = []): array
{
    return $overrides + [
        'campaign_id' => test()->campaign->id,
        'amount' => '15,50',
        'paid_on' => today()->toDateString(),
        'method' => PayoutMethod::Cheque->value,
        'reference' => ' 1042 ',
    ];
}

it('records a payout in cents, copying the organization and store from the campaign', function () {
    $payout = SavePayout::run($this->manager, payoutData());

    expect($payout->amount_cents)->toBe(1550)
        ->and($payout->organization_id)->toBe($this->campaign->organization_id)
        ->and($payout->store_id)->toBe($this->store->id)
        ->and($payout->reference)->toBe('1042')
        ->and($payout->recorded_by)->toBe($this->manager->id)
        ->and($this->campaign->fresh()->balanceCents())->toBe(4000 - 1550);
});

it('completes the campaign once sales are over and the organization is fully paid, and reopens it when a payout is archived', function () {
    SavePayout::run($this->manager, payoutData(['amount' => '15']));
    expect($this->campaign->fresh()->status)->toBe(CampaignStatus::Scheduled);

    $last = SavePayout::run($this->manager, payoutData(['amount' => '25']));
    expect($this->campaign->fresh()->status)->toBe(CampaignStatus::Completed);

    $last->delete();
    expect($this->campaign->fresh()->status)->toBe(CampaignStatus::Scheduled)
        ->and($this->campaign->fresh()->currentStatus())->toBe(CampaignStatus::Closed);
});

it('does not complete a campaign whose sales are still open', function () {
    $this->campaign->update(['sale_ends_on' => today()->addDay()]);

    SavePayout::run($this->manager, payoutData(['amount' => '40']));

    expect($this->campaign->fresh()->status)->toBe(CampaignStatus::Scheduled);
});

it('refuses a campaign of a store the manager does not run', function () {
    $foreign = Campaign::factory()->create(['status' => CampaignStatus::Scheduled]);

    SavePayout::run($this->manager, payoutData(['campaign_id' => $foreign->id]));
})->throws(AuthorizationException::class);

it('refuses a draft campaign, a zero amount and a future date', function (array $overrides, string $field) {
    if ($overrides === ['draft']) {
        $this->campaign->update(['status' => CampaignStatus::Draft]);
        $overrides = [];
    }

    expect(fn () => SavePayout::run($this->manager, payoutData($overrides)))
        ->toThrow(fn (ValidationException $e) => expect($e->errors())->toHaveKey($field));

    expect(Payout::count())->toBe(0);
})->with([
    'draft campaign' => [['draft'], 'campaign_id'],
    'zero amount' => [['amount' => '0'], 'amount'],
    'future date' => [['paid_on' => today()->addDay()->toDateString()], 'paid_on'],
]);
