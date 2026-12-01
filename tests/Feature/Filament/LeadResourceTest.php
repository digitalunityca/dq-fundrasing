<?php

use App\Actions\Leads\ChangeLeadStatus;
use App\Actions\Leads\ConvertLeadToOrganization;
use App\Actions\SyncRolesAndPermissions;
use App\Enums\LeadStatus;
use App\Enums\Role;
use App\Filament\Resources\Leads\Pages\ListLeads;
use App\Filament\Resources\Leads\Pages\ViewLead;
use App\Filament\Resources\Organizations\Pages\EditOrganization;
use App\Models\Lead;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    SyncRolesAndPermissions::run();
    $this->manager = User::factory()->create()->assignRole(Role::Manager);
    $this->lead = Lead::factory()->create([
        'organization_name' => 'Club de soccer Les Aigles',
        'contact_name' => 'Hélène Tremblay',
        'email' => 'helene@example.com',
        'phone' => '(514) 555-0123',
    ]);
});

it('is open to managers and super admins, closed to store staff', function () {
    $this->actingAs($this->manager)->get(route('filament.admin.resources.leads.index'))->assertOk();
    $this->actingAs(User::factory()->create()->assignRole(Role::SuperAdmin))->get(route('filament.admin.resources.leads.view', $this->lead))->assertOk();
    $this->actingAs(User::factory()->create()->assignRole(Role::StoreStaff))->get(route('filament.admin.resources.leads.index'))->assertForbidden();
});

it('lists requests and finds one by exact email', function () {
    $other = Lead::factory()->create();
    $this->actingAs($this->manager);

    Livewire::test(ListLeads::class)
        ->assertCanSeeTableRecords([$this->lead, $other])
        ->searchTable('HELENE@example.com')
        ->assertCanSeeTableRecords([$this->lead])
        ->assertCanNotSeeTableRecords([$other]);
});

it('changes the status from the list and from the record', function () {
    $this->actingAs($this->manager);

    Livewire::test(ListLeads::class)->call('updateTableColumnState', 'status', (string) $this->lead->getKey(), LeadStatus::Contacted->value);
    expect($this->lead->refresh()->status)->toBe(LeadStatus::Contacted);

    Livewire::test(ViewLead::class, ['record' => $this->lead->getRouteKey()])
        ->callAction('changeStatus', ['status' => LeadStatus::Qualified->value])
        ->assertHasNoFormErrors();
    expect($this->lead->refresh()->status)->toBe(LeadStatus::Qualified);
});

it('saves optional notes', function () {
    $this->actingAs($this->manager);

    Livewire::test(ViewLead::class, ['record' => $this->lead->getRouteKey()])
        ->callAction('notes', ['notes' => ' Rappeler lundi '])
        ->assertHasNoFormErrors();

    expect($this->lead->refresh()->notes)->toBe('Rappeler lundi');
});

it('converts a request into a prefilled organization and links both ways', function () {
    $this->actingAs($this->manager);

    Livewire::test(ViewLead::class, ['record' => $this->lead->getRouteKey()])
        ->mountAction('convert')
        ->assertSchemaStateSet([
            'name' => 'Club de soccer Les Aigles',
            'contact_name' => 'Hélène Tremblay',
            'contact_email' => 'helene@example.com',
            'contact_phone' => '(514) 555-0123',
            'default_earned_percentage' => config('platform.default_organization_earned_percentage'),
        ])
        ->callMountedAction()
        ->assertHasNoFormErrors();

    $organization = Organization::sole();
    $lead = $this->lead->refresh();
    expect($lead->organization_id)->toBe($organization->id)
        ->and($lead->status)->toBe(LeadStatus::Converted)
        ->and($lead->converted_at)->not->toBeNull()
        ->and($organization->sourceLead->is($lead))->toBeTrue()
        ->and($organization->contact_email)->toBe('helene@example.com');

    Livewire::test(EditOrganization::class, ['record' => $organization->getRouteKey()])
        ->assertActionVisible('sourceLead');

    Livewire::test(ViewLead::class, ['record' => $lead->getRouteKey()])
        ->assertActionHidden('convert')
        ->assertActionHidden('changeStatus')
        ->assertSee('Club de soccer Les Aigles');
});

it('never converts the same request twice nor changes a converted status', function () {
    ConvertLeadToOrganization::run($this->manager, $this->lead, ConvertLeadToOrganization::prefill($this->lead));

    expect(fn () => ConvertLeadToOrganization::run($this->manager, $this->lead, ['name' => 'Autre nom'] + ConvertLeadToOrganization::prefill($this->lead)))
        ->toThrow(ValidationException::class)
        ->and(fn () => ChangeLeadStatus::run($this->manager, $this->lead->refresh(), LeadStatus::Lost))
        ->toThrow(ValidationException::class);

    expect(Organization::count())->toBe(1);
});

it('refuses converted as a status picked by hand', function () {
    expect(fn () => ChangeLeadStatus::run($this->manager, $this->lead, LeadStatus::Converted))->toThrow(ValidationException::class);
});

it('reports a name already taken by an organization', function () {
    Organization::factory()->create(['name' => 'Club de soccer Les Aigles']);
    $this->actingAs($this->manager);

    Livewire::test(ViewLead::class, ['record' => $this->lead->getRouteKey()])
        ->callAction('convert')
        ->assertHasFormErrors(['name']);

    expect($this->lead->refresh()->isConverted())->toBeFalse();
});
