<?php

use App\Actions\Campaigns\DuplicateCampaign;
use App\Actions\Campaigns\GenerateStudentCodes;
use App\Actions\Campaigns\PublishCampaign;
use App\Actions\Campaigns\UnpublishCampaign;
use App\Actions\SyncRolesAndPermissions;
use App\Enums\CampaignStatus;
use App\Enums\Role;
use App\Models\Campaign;
use App\Models\Category;
use App\Models\Design;
use App\Models\Organization;
use App\Models\Store;
use App\Models\Student;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    SyncRolesAndPermissions::run();
    $this->store = Store::factory()->create();
    $this->manager = User::factory()->create()->assignRole(Role::Manager);
    $this->manager->stores()->attach($this->store);
    $this->campaign = Campaign::factory()->for(Organization::factory()->for($this->store))->create(['slug' => 'laurier', 'earned_percentage' => 17.5]);

    $design = Design::factory()->for(Category::factory()->withSizes())->create();
    $item = $this->campaign->designs()->create(['design_id' => $design->id, 'position' => 0]);
    $item->sizes()->attach($design->category->sizes->first());
});

it('duplicates the settings and designs into a new draft without codes', function () {
    Student::factory()->for($this->campaign)->count(3)->create();
    $this->campaign->update(['status' => CampaignStatus::Completed, 'message_fr' => 'Merci !']);

    $copy = DuplicateCampaign::run($this->manager, $this->campaign, [
        'name' => 'Printemps 2028', 'slug' => 'laurier-2028',
        'sale_starts_on' => '2028-03-01', 'sale_ends_on' => '2028-03-14',
        'pickup_starts_on' => '2028-03-20', 'pickup_ends_on' => '2028-03-22',
    ]);

    expect($copy)
        ->status->toBe(CampaignStatus::Draft)
        ->slug->toBe('laurier-2028')
        ->organization_id->toBe($this->campaign->organization_id)
        ->earned_percentage->toBe('17.50')
        ->message_fr->toBe('Merci !')
        ->and($copy->students()->count())->toBe(0)
        ->and($copy->designs->first()->sizes->modelKeys())->toBe($this->campaign->designs->first()->sizes->modelKeys());
});

it('publishes a draft and takes it back to draft before sales start', function () {
    PublishCampaign::run($this->manager, $this->campaign);
    expect($this->campaign->currentStatus())->toBe(CampaignStatus::Scheduled);

    UnpublishCampaign::run($this->manager, $this->campaign);
    expect($this->campaign->status)->toBe(CampaignStatus::Draft);
});

it('derives open and closed from the sale period', function () {
    $this->campaign->update(['status' => CampaignStatus::Scheduled]);

    $this->travelTo($this->campaign->sale_starts_on);
    expect($this->campaign->currentStatus())->toBe(CampaignStatus::Open)
        ->and(Campaign::whereCurrentStatus(CampaignStatus::Open)->count())->toBe(1);

    $this->travelTo($this->campaign->sale_ends_on->addDay());
    expect($this->campaign->currentStatus())->toBe(CampaignStatus::Closed)
        ->and(Campaign::whereCurrentStatus(CampaignStatus::Closed)->count())->toBe(1);

    expect(fn () => UnpublishCampaign::run($this->manager, $this->campaign))->toThrow(ValidationException::class);
});

it('refuses to publish a campaign whose sales are over', function () {
    $this->travelTo($this->campaign->sale_ends_on->addDay());

    PublishCampaign::run($this->manager, $this->campaign);
})->throws(ValidationException::class);

it('generates the requested number of unique codes, and more later', function () {
    $first = GenerateStudentCodes::run($this->manager, $this->campaign, 30);
    $more = GenerateStudentCodes::run($this->manager, $this->campaign, 5);

    $codes = $this->campaign->students()->pluck('code');
    expect($first)->toHaveCount(30)
        ->and($more)->toHaveCount(5)
        ->and($codes->unique())->toHaveCount(35)
        ->and($codes->every(fn (string $code): bool => (bool) preg_match('/^[A-HJ-NP-Z2-9]{6}$/', $code)))->toBeTrue();
});

it('builds the referral link on the campaign subdomain', function () {
    config(['app.url' => 'https://dq-fundraising.ca', 'platform.root_domain' => 'dq-fundraising.ca']);
    $student = Student::factory()->for($this->campaign)->create(['code' => 'K7M2QP']);

    expect($student->referralUrl())->toBe('https://laurier.dq-fundraising.ca/r/K7M2QP')
        ->and($student->shortLink())->toBe('laurier.dq-fundraising.ca/r/K7M2QP');
});

it('refuses a quantity out of range', function (int $quantity) {
    GenerateStudentCodes::run($this->manager, $this->campaign, $quantity);
})->with([0, GenerateStudentCodes::MAX_PER_BATCH + 1])->throws(ValidationException::class);

it('refuses to generate codes for a campaign of another store', function () {
    $foreign = Campaign::factory()->create();

    GenerateStudentCodes::run($this->manager, $foreign, 10);
})->throws(AuthorizationException::class);

it('leaves inactive designs out of a duplicate', function () {
    $inactive = Design::factory()->for(Category::factory()->withSizes())->create(['is_active' => false]);
    $this->campaign->designs()->create(['design_id' => $inactive->id, 'position' => 1])->sizes()->attach($inactive->category->sizes);

    $copy = DuplicateCampaign::run($this->manager, $this->campaign, [
        'name' => 'Printemps 2028', 'slug' => 'laurier-2028',
        'sale_starts_on' => '2028-03-01', 'sale_ends_on' => '2028-03-14',
        'pickup_starts_on' => '2028-03-20', 'pickup_ends_on' => '2028-03-22',
    ]);

    expect($copy->designs->pluck('design_id')->all())->toBe([$this->campaign->designs->first()->design_id]);
});
