<?php

use App\Actions\Campaigns\SaveCampaign;
use App\Actions\SyncRolesAndPermissions;
use App\Enums\CampaignStatus;
use App\Enums\Role;
use App\Models\Campaign;
use App\Models\Category;
use App\Models\Design;
use App\Models\Flavour;
use App\Models\Organization;
use App\Models\Store;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    SyncRolesAndPermissions::run();
    $this->store = Store::factory()->create();
    $this->manager = User::factory()->create()->assignRole(Role::Manager);
    $this->manager->stores()->attach($this->store);
    $this->organization = Organization::factory()->create(['name' => 'École Laurier', 'default_earned_percentage' => 18]);

    $this->blizzard = Category::factory()->withSizes()->create();
    $this->blizzard->flavours()->attach($this->flavours = Flavour::factory()->count(2)->create());
    $this->design = Design::factory()->for($this->blizzard)->create();
    $this->otherDesign = Design::factory()->for(Category::factory()->withSizes())->create();
});

function campaignData(array $overrides = []): array
{
    $test = test();

    return array_replace([
        'store_id' => $test->store->id,
        'organization_id' => $test->organization->id,
        'name' => 'Printemps 2027',
        'slug' => 'ecole-laurier',
        'sale_starts_on' => '2027-03-01',
        'sale_ends_on' => '2027-03-14',
        'pickup_starts_on' => '2027-03-20',
        'pickup_ends_on' => '2027-03-22',
        'earned_percentage' => 18,
        'designs' => [
            ['design_id' => $test->otherDesign->id, 'size_ids' => $test->otherDesign->category->sizes->modelKeys()],
            ['design_id' => $test->design->id, 'size_ids' => [$test->blizzard->sizes->first()->id], 'flavour_ids' => $test->flavours->modelKeys()],
        ],
    ], $overrides);
}

it('creates a draft campaign in the organization\'s store with its designs in order', function () {
    $campaign = SaveCampaign::run($this->manager, campaignData(['slug' => '  Ecole-Laurier ']));

    expect($campaign)
        ->status->toBe(CampaignStatus::Draft)
        ->slug->toBe('ecole-laurier')
        ->store_id->toBe($this->store->id)
        ->and($campaign->designs->pluck('design_id')->all())->toBe([$this->otherDesign->id, $this->design->id])
        ->and($campaign->designs->last()->sizes->modelKeys())->toBe([$this->blizzard->sizes->first()->id])
        ->and($campaign->designs->last()->flavours)->toHaveCount(2);
});

it('runs the campaign in the store picked, only among the manager\'s stores', function () {
    expect(SaveCampaign::run($this->manager, campaignData())->store_id)->toBe($this->store->id);

    SaveCampaign::run($this->manager, campaignData(['slug' => 'autre', 'store_id' => Store::factory()->create()->id]));
})->throws(AuthorizationException::class);

it('refuses users without the campaigns permission', function () {
    $staff = User::factory()->create()->assignRole(Role::StoreStaff);
    $staff->stores()->attach($this->store);

    SaveCampaign::run($staff, campaignData());
})->throws(AuthorizationException::class);

it('validates the dates in order', function (array $dates, string $field) {
    expect(fn () => SaveCampaign::run($this->manager, campaignData($dates)))
        ->toThrow(fn (ValidationException $e) => expect($e->errors())->toHaveKey($field));
})->with([
    'sales end before they start' => [['sale_ends_on' => '2027-02-28'], 'sale_ends_on'],
    'pickup before sales end' => [['pickup_starts_on' => '2027-03-13'], 'pickup_starts_on'],
    'pickup ends before it starts' => [['pickup_ends_on' => '2027-03-19'], 'pickup_ends_on'],
]);

it('validates the address', function (string $slug) {
    Campaign::factory()->create(['slug' => 'pris', 'deleted_at' => now()]);

    expect(fn () => SaveCampaign::run($this->manager, campaignData(['slug' => $slug])))
        ->toThrow(fn (ValidationException $e) => expect($e->errors())->toHaveKey('slug'));
})->with(['école', 'ab', 'with space', '-start', 'double--hyphen', 'pris']);

it('only offers sizes and flavours of the design\'s category, and needs a flavour when it has some', function (array $item, string $field) {
    $item += ['design_id' => test()->design->id];

    expect(fn () => SaveCampaign::run($this->manager, campaignData(['designs' => [$item]])))
        ->toThrow(fn (ValidationException $e) => expect($e->errors())->toHaveKey("designs.0.{$field}"));
})->with([
    'foreign size' => [fn () => ['size_ids' => test()->otherDesign->category->sizes->modelKeys(), 'flavour_ids' => test()->flavours->modelKeys()], 'size_ids'],
    'no size' => [fn () => ['size_ids' => [], 'flavour_ids' => test()->flavours->modelKeys()], 'size_ids'],
    'no flavour' => [fn () => ['size_ids' => test()->blizzard->sizes->modelKeys(), 'flavour_ids' => []], 'flavour_ids'],
    'foreign flavour' => [fn () => ['size_ids' => test()->blizzard->sizes->modelKeys(), 'flavour_ids' => [Flavour::factory()->create()->id]], 'flavour_ids'],
]);

it('refuses the same design twice and an empty design list', function (array $designs, string $field) {
    expect(fn () => SaveCampaign::run($this->manager, campaignData(['designs' => $designs])))
        ->toThrow(fn (ValidationException $e) => expect($e->errors())->toHaveKey($field));
})->with([
    'twice' => [fn () => array_fill(0, 2, ['design_id' => test()->otherDesign->id, 'size_ids' => test()->otherDesign->category->sizes->modelKeys()]), 'designs.1.design_id'],
    'none' => [[], 'designs'],
]);

it('reorders, removes and restores designs on update', function () {
    $campaign = SaveCampaign::run($this->manager, campaignData());
    $removed = $campaign->designs->first();

    SaveCampaign::run($this->manager, campaignData(['designs' => [campaignData()['designs'][1]]]), $campaign);
    expect($campaign->designs()->pluck('design_id')->all())->toBe([$this->design->id])
        ->and($removed->fresh()->trashed())->toBeTrue();

    SaveCampaign::run($this->manager, campaignData(['designs' => array_reverse(campaignData()['designs'])]), $campaign);
    expect($campaign->designs()->pluck('design_id')->all())->toBe([$this->design->id, $this->otherDesign->id])
        ->and($removed->fresh()->trashed())->toBeFalse();
});

it('locks the address, organization and store once the campaign is published', function () {
    $campaign = SaveCampaign::run($this->manager, campaignData());
    $otherOrganization = Organization::factory()->create();

    expect(SaveCampaign::run($this->manager, campaignData(['slug' => 'nouveau']), $campaign)->slug)->toBe('nouveau');

    $campaign->update(['status' => CampaignStatus::Scheduled]);

    $otherStore = Store::factory()->create();
    $this->manager->stores()->attach($otherStore);
    $this->manager->load('stores');

    expect(fn () => SaveCampaign::run($this->manager, campaignData(['slug' => 'encore-nouveau', 'organization_id' => $otherOrganization->id, 'store_id' => $otherStore->id]), $campaign))
        ->toThrow(fn (ValidationException $e) => expect($e->errors())->toHaveKeys(['slug', 'organization_id', 'store_id']));

    expect(SaveCampaign::run($this->manager, campaignData(['slug' => 'nouveau', 'name' => 'Renommée']), $campaign)->name)->toBe('Renommée');
});

it('suggests a unique subdomain from the organization and campaign names', function () {
    Campaign::factory()->create(['slug' => 'ecole-laurier-printemps-2027', 'deleted_at' => now()]);

    expect(Campaign::suggestSlug('École Laurier', 'Printemps 2027'))->toBe('ecole-laurier-printemps-2027-2')
        ->and(Campaign::suggestSlug('École primaire Les Explorateurs de Saint-Jérôme-des-Laurentides', 'Printemps 2027'))
        ->toHaveLength(60)->not->toEndWith('-')
        ->and(Campaign::suggestSlug(null, null))->toBe('');
});

it('refuses an inactive design on a new campaign but keeps it on a campaign that already sells it', function (string $inactive) {
    $campaign = SaveCampaign::run($this->manager, campaignData());
    $inactive === 'design'
        ? $this->design->update(['is_active' => false])
        : $this->blizzard->update(['is_active' => false]);

    expect(SaveCampaign::run($this->manager, campaignData(['name' => 'Renommée']), $campaign)->designs)->toHaveCount(2);

    expect(fn () => SaveCampaign::run($this->manager, campaignData(['slug' => 'autre-campagne'])))
        ->toThrow(fn (ValidationException $e) => expect($e->errors())->toHaveKey('designs.1.design_id'));
})->with(['design', 'category']);
