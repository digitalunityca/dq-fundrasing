<?php

use App\Actions\SyncRolesAndPermissions;
use App\Enums\GroupType;
use App\Enums\LeadStatus;
use App\Enums\Role;
use App\Livewire\Storefront\OrganizeCampaignPage;
use App\Mail\NewLeadNotice;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\User;
use App\Rules\Turnstile;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

beforeEach(function () {
    Mail::fake();
    Http::swap(new HttpFactory);
    Http::fake([Turnstile::VERIFY_URL => Http::response(['success' => true])]);
});

function fillCampaignRequest(array $overrides = [])
{
    return Livewire::test(OrganizeCampaignPage::class)
        ->set(array_merge([
            'organizationName' => '  club de soccer   les aigles ',
            'groupType' => GroupType::SportsTeam->value,
            'city' => 'Laval',
            'contactName' => 'Hélène D\'Amour',
            'email' => ' Helene@Example.com ',
            'phone' => '514-555-0123',
            'expectedParticipants' => '40',
            'desiredPeriod' => 'Printemps 2027',
            'message' => 'Pour notre tournoi.',
            'turnstileToken' => 'token',
        ], $overrides));
}

it('serves the page in French and in English', function () {
    $this->get('https://'.config('platform.root_domain').'/organiser-une-campagne')
        ->assertOk()->assertSee('Demander une campagne');

    $this->get('https://'.config('platform.root_domain').'/en/organize-a-campaign')
        ->assertOk()->assertSee('Request a campaign');
});

it('saves the request with encrypted contact details and thanks the visitor', function () {
    fillCampaignRequest()->call('submit')->assertHasNoErrors()->assertSet('sent', true)->assertSee('Merci, votre demande est envoyée');

    $lead = Lead::sole();
    expect($lead->organization_name)->toBe('club de soccer les aigles')
        ->and($lead->email)->toBe('helene@example.com')
        ->and($lead->phone)->toBe('(514) 555-0123')
        ->and($lead->expected_participants)->toBe(40)
        ->and($lead->status)->toBe(LeadStatus::New)
        ->and($lead->locale)->toBe('fr')
        ->and($lead->email_hash)->toBe(Customer::hashEmail('helene@example.com'));

    $this->assertDatabaseMissing('leads', ['email' => 'helene@example.com']);
});

it('tells the configured address, or every Super Admin, in French', function () {
    SyncRolesAndPermissions::run();
    $admin = User::factory()->create()->assignRole(Role::SuperAdmin);
    User::factory()->create()->assignRole(Role::Manager);

    fillCampaignRequest()->call('submit');
    Mail::assertQueued(NewLeadNotice::class, fn (NewLeadNotice $mail): bool => $mail->hasTo($admin->email) && $mail->locale === 'fr' && $mail->hasReplyTo('helene@example.com'));
    Mail::assertQueuedCount(1);

    config(['platform.leads_notification_email' => 'Ventes@DQ.example']);
    fillCampaignRequest(['organizationName' => 'Chorale Laurier'])->call('submit');
    Mail::assertQueued(NewLeadNotice::class, fn (NewLeadNotice $mail): bool => $mail->hasTo('ventes@dq.example') && ! $mail->hasTo($admin->email));
});

it('keeps the optional fields optional and checks the required ones', function () {
    fillCampaignRequest(['expectedParticipants' => '', 'desiredPeriod' => '', 'message' => ''])
        ->call('submit')->assertHasNoErrors();

    fillCampaignRequest(['organizationName' => '', 'groupType' => 'circus', 'phone' => '555', 'expectedParticipants' => 'beaucoup'])
        ->call('submit')
        ->assertHasErrors(['organizationName' => 'required', 'groupType', 'phone', 'expectedParticipants'])
        ->assertSet('sent', false);

    expect(Lead::count())->toBe(1);
});

it('refuses a request that fails the robot check', function () {
    Http::swap(new HttpFactory);
    Http::fake([Turnstile::VERIFY_URL => Http::response(['success' => false])]);

    fillCampaignRequest()->call('submit')->assertHasErrors('turnstileToken');

    expect(Lead::count())->toBe(0);
    Mail::assertNothingQueued();
});

it('renders the team notice with the request and a link to it', function () {
    $lead = Lead::factory()->create(['organization_name' => 'Chorale Laurier', 'message' => 'Pour notre voyage à Québec.']);

    app()->setLocale('fr');
    expect((new NewLeadNotice($lead))->render())
        ->toContain('Chorale Laurier')
        ->toContain('Pour notre voyage à Québec.')
        ->toContain('Ouvrir la demande')
        ->toContain('/leads/'.$lead->id);
});
