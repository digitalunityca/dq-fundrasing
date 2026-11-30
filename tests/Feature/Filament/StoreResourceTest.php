<?php

use App\Actions\SyncRolesAndPermissions;
use App\Enums\Role;
use App\Filament\Resources\Stores\Pages\CreateStore;
use App\Filament\Resources\Stores\Pages\EditStore;
use App\Filament\Resources\Stores\Pages\ListStores;
use App\Filament\Resources\Stores\Pages\ViewStore;
use App\Models\Store;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Livewire\Livewire;

beforeEach(function () {
    SyncRolesAndPermissions::run();
    $this->store = Store::factory()->create();
    $this->otherStore = Store::factory()->create();
    $this->admin = User::factory()->create()->assignRole(Role::SuperAdmin);
    $this->manager = User::factory()->create()->assignRole(Role::Manager);
    $this->manager->stores()->attach($this->store);
});

/** @return array<string, string> */
function storeFormData(array $overrides = []): array
{
    return $overrides + [
        'name' => 'DQ Saint-Jérôme',
        'address' => '600 boul. des Laurentides',
        'city' => 'Saint-Jérôme',
        'province' => 'QC',
        'postal_code' => 'j7z4m5',
        'phone' => '514-708-0782',
        'contact_email' => ' DQ600@Example.com ',
        'map_url' => 'https://maps.app.goo.gl/CYSu5V9m6T6s4PoA6',
        'opening_hours_fr' => 'Lundi – vendredi : 11 h – 22 h',
        'opening_hours_en' => '',
        'stripe_secret_key' => 'sk_test_abcdefghij1234',
        'stripe_webhook_secret' => 'whsec_abcdefghij5678',
    ];
}

it('is closed to store staff', function () {
    $staff = User::factory()->create()->assignRole(Role::StoreStaff);
    $staff->stores()->attach($this->store);

    $this->actingAs($staff)
        ->get(route('filament.admin.resources.stores.index'))
        ->assertForbidden();
});

it('lists only the manager\'s stores, read-only', function () {
    $this->actingAs($this->manager);

    Livewire::test(ListStores::class)
        ->assertCanSeeTableRecords([$this->store])
        ->assertCanNotSeeTableRecords([$this->otherStore])
        ->assertActionHidden('create');

    $this->get(route('filament.admin.resources.stores.view', $this->store))->assertOk();
    $this->get(route('filament.admin.resources.stores.edit', $this->store))->assertForbidden();
    $this->get(route('filament.admin.resources.stores.create'))->assertForbidden();
    $this->get(route('filament.admin.resources.stores.view', $this->otherStore))->assertNotFound();
});

it('never shows the Stripe keys to a manager', function () {
    $store = Store::factory()->withStripe()->create();
    $this->manager->stores()->attach($store);
    $this->actingAs($this->manager);

    Livewire::test(ViewStore::class, ['record' => $store->getRouteKey()])
        ->assertSchemaComponentHidden('stripe_secret_key')
        ->assertDontSee('1234')
        ->assertSee(__('Online payment is set up.'));
});

it('lets a Super Admin create a store with its Stripe keys, cleaned up', function () {
    $this->actingAs($this->admin);

    Livewire::test(CreateStore::class)
        ->fillForm(storeFormData())
        ->call('create')
        ->assertHasNoFormErrors();

    $store = Store::firstWhere('name', 'DQ Saint-Jérôme');
    expect($store)
        ->postal_code->toBe('J7Z 4M5')
        ->contact_email->toBe('dq600@example.com')
        ->opening_hours_en->toBeNull()
        ->payment_credentials->toBe(['secret_key' => 'sk_test_abcdefghij1234', 'webhook_secret' => 'whsec_abcdefghij5678'])
        ->and($store->localized('opening_hours', 'en'))->toBe('Lundi – vendredi : 11 h – 22 h');
});

it('keeps the saved Stripe keys when left blank, and replaces one when typed', function () {
    $store = Store::factory()->withStripe()->create();
    $this->actingAs($this->admin);

    Livewire::test(EditStore::class, ['record' => $store->getRouteKey()])
        ->assertSchemaStateSet(['stripe_secret_key' => null])
        ->fillForm(['phone' => '450-555-0000', 'stripe_webhook_secret' => 'whsec_newsecret0000'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($store->fresh())
        ->phone->toBe('450-555-0000')
        ->payment_credentials->secret_key->toBe('sk_test_'.str_repeat('a', 20).'1234')
        ->payment_credentials->webhook_secret->toBe('whsec_newsecret0000');
});

it('refuses a duplicate name however it is typed, in French', function () {
    Store::factory()->create(['name' => 'DQ Saint-Jérôme']);
    app()->setLocale('fr');
    $this->actingAs($this->admin);

    Livewire::test(CreateStore::class)
        ->fillForm(storeFormData(['name' => 'dq  SAINT-JEROME']))
        ->call('create')
        ->assertHasFormErrors(['name' => 'Une autre succursale porte déjà ce nom.']);
});

it('checks the address, contact and Stripe formats', function () {
    $this->actingAs($this->admin);

    Livewire::test(CreateStore::class)
        ->fillForm(storeFormData([
            'postal_code' => '12345',
            'phone' => '555-01',
            'contact_email' => 'pas-un-courriel',
            'map_url' => 'pas une url',
            'opening_hours_fr' => '',
            'stripe_secret_key' => 'pk_test_abcdefghij1234',
            'stripe_webhook_secret' => 'secret',
        ]))
        ->call('create')
        ->assertHasFormErrors(['postal_code', 'phone', 'contact_email', 'map_url', 'opening_hours_fr', 'stripe_secret_key', 'stripe_webhook_secret']);

    expect(Store::count())->toBe(2);
});

it('soft deletes a store', function () {
    $this->actingAs($this->admin);

    Livewire::test(EditStore::class, ['record' => $this->otherStore->getRouteKey()])
        ->callAction(DeleteAction::class);

    expect($this->otherStore->fresh()->trashed())->toBeTrue();
});
