<?php

use App\Actions\SyncRolesAndPermissions;
use App\Enums\Role;
use App\Filament\Resources\Stores\Pages\CreateStore;
use App\Filament\Resources\Stores\Pages\EditStore;
use App\Filament\Resources\Stores\Pages\ListStores;
use App\Filament\Resources\Stores\Pages\ViewStore;
use App\Models\Organization;
use App\Models\PaymentMethod;
use App\Models\Store;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

beforeEach(function () {
    SyncRolesAndPermissions::run();
    $this->store = Store::factory()->create();
    $this->otherStore = Store::factory()->create();
    $this->admin = User::factory()->create()->assignRole(Role::SuperAdmin);
    $this->manager = User::factory()->create()->assignRole(Role::Manager);
    $this->manager->stores()->attach($this->store);
    $this->stripe = PaymentMethod::sole();
});

/** @return array<string, mixed> */
function storeFormData(array $overrides = []): array
{
    return array_replace_recursive([
        'name' => 'DQ Saint-Jérôme',
        'address' => '600 boul. des Laurentides',
        'city' => 'Saint-Jérôme',
        'province' => 'QC',
        'postal_code' => 'j7z4m5',
        'phone' => '514-708-0782',
        'contact_email' => ' DQ600@Example.com ',
        'opening_hours_fr' => 'Lundi – vendredi : 11 h – 22 h',
        'opening_hours_en' => 'Monday – Friday: 11 a.m. – 10 p.m.',
        'payment_method' => 'stripe',
        'payment_credentials' => [
            'stripe' => [
                'publishable_key' => 'pk_test_abcdefghij0000',
                'secret_key' => 'sk_test_abcdefghij1234',
                'webhook_secret' => null,
            ],
        ],
    ], $overrides);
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

it('never shows payment keys to a manager', function () {
    $store = Store::factory()->withStripe()->create();
    $this->manager->stores()->attach($store);
    $this->actingAs($this->manager);

    Livewire::test(ViewStore::class, ['record' => $store->getRouteKey()])
        ->assertFormFieldDoesNotExist('payment_credentials.stripe.secret_key')
        ->assertDontSee('1234')
        ->assertSee(__('Online payment is set up (:methods).', ['methods' => 'Stripe']));
});

it('lets a Super Admin create a store that accepts Stripe, cleaned up', function () {
    $this->actingAs($this->admin);

    Livewire::test(CreateStore::class)
        ->fillForm(storeFormData())
        ->call('create')
        ->assertHasNoFormErrors();

    $store = Store::firstWhere('name', 'DQ Saint-Jérôme');
    expect($store)
        ->postal_code->toBe('J7Z 4M5')
        ->contact_email->toBe('dq600@example.com')
        ->map_url->toStartWith('https://www.google.com/maps/search/')
        ->acceptsOnlinePayment()->toBeTrue()
        ->and($store->paymentLink($this->stripe)->credentials)->toBe(['publishable_key' => 'pk_test_abcdefghij0000', 'secret_key' => 'sk_test_abcdefghij1234']);
});

it('shows the map link as soon as the address is typed', function () {
    $this->actingAs($this->admin);

    Livewire::test(CreateStore::class)
        ->assertSee(__('Fill in the address to get the map link.'))
        ->fillForm(['name' => 'DQ Test', 'address' => '600 boul. des Laurentides', 'city' => 'Saint-Jérôme', 'postal_code' => 'j7z4m5'])
        ->assertSeeHtml('https://www.google.com/maps/search/?api=1&amp;query=DQ%20Test%2C%20600%20boul.%20des%20Laurentides%2C%20Saint-J%C3%A9r%C3%B4me%2C%20QC%20J7Z%204M5');
});

it('requires French and English opening hours, and both pickup texts or neither', function () {
    $this->actingAs($this->admin);

    Livewire::test(CreateStore::class)
        ->fillForm(storeFormData(['opening_hours_en' => '', 'pickup_instructions_fr' => 'Au comptoir']))
        ->call('create')
        ->assertHasFormErrors(['opening_hours_en' => 'required', 'pickup_instructions_en']);
});

it('keeps the saved keys when left blank, and replaces one when typed', function () {
    $store = Store::factory()->withStripe()->create();
    $this->actingAs($this->admin);

    Livewire::test(EditStore::class, ['record' => $store->getRouteKey()])
        ->assertSchemaStateSet(['payment_method' => 'stripe', 'payment_credentials.stripe.secret_key' => null])
        ->fillForm(['phone' => '450-555-0000', 'payment_credentials' => ['stripe' => ['webhook_secret' => 'whsec_newsecret0000']]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($store->fresh()->phone)->toBe('(450) 555-0000')
        ->and($store->fresh()->paymentLink($this->stripe)->credentials)->toBe([
            'webhook_secret' => 'whsec_newsecret0000',
            'publishable_key' => 'pk_test_'.str_repeat('c', 20).'0000',
            'secret_key' => 'sk_test_'.str_repeat('a', 20).'1234',
        ]);
});

it('shows a Super Admin the store\'s Stripe webhook address once saved', function () {
    $store = Store::factory()->withStripe()->create();
    $this->actingAs($this->admin);

    Livewire::test(CreateStore::class)
        ->assertSee(__('Save the store first to get its webhook address.'));

    Livewire::test(EditStore::class, ['record' => $store->getRouteKey()])
        ->assertSee(route('webhooks.stripe', $store));
});

it('asks for the keys of the chosen payment method only', function () {
    $this->actingAs($this->admin);

    Livewire::test(CreateStore::class)
        ->fillForm(storeFormData(['payment_credentials' => ['stripe' => ['publishable_key' => null, 'secret_key' => null]]]))
        ->call('create')
        ->assertHasFormErrors(['payment_credentials.stripe.publishable_key' => 'required', 'payment_credentials.stripe.secret_key' => 'required'])
        ->assertHasNoFormErrors(['payment_credentials.stripe.webhook_secret']);

    expect(Store::where('name', 'DQ Saint-Jérôme')->exists())->toBeFalse();
});

it('requires a payment method, Stripe by default', function () {
    $this->actingAs($this->admin);

    Livewire::test(CreateStore::class)
        ->assertSchemaStateSet(['payment_method' => 'stripe'])
        ->fillForm(storeFormData(['payment_method' => null]))
        ->call('create')
        ->assertHasFormErrors(['payment_method' => 'required']);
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

it('checks the address, contact and key formats', function () {
    $this->actingAs($this->admin);

    Livewire::test(CreateStore::class)
        ->fillForm(storeFormData([
            'postal_code' => '12345',
            'phone' => '555-01',
            'contact_email' => 'pas-un-courriel',
            'opening_hours_fr' => '',
            'payment_credentials' => ['stripe' => ['publishable_key' => 'sk_test_abcdefghij1234', 'secret_key' => 'pk_test_abcdefghij1234', 'webhook_secret' => 'secret']],
        ]))
        ->call('create')
        ->assertHasFormErrors(['postal_code', 'phone', 'contact_email', 'opening_hours_fr', 'payment_credentials.stripe.publishable_key', 'payment_credentials.stripe.secret_key', 'payment_credentials.stripe.webhook_secret']);

    expect(Store::count())->toBe(2);
});

it('refuses a short phone number and an email domain that does not exist', function () {
    $this->actingAs($this->admin);

    Livewire::test(CreateStore::class)
        ->fillForm(storeFormData(['phone' => '(514) 555-012', 'contact_email' => 'dq600@nowhere.invalid']))
        ->call('create')
        ->assertHasFormErrors(['phone', 'contact_email']);

    expect(Store::count())->toBe(2);
});

it('refuses mixing a test key with a live key', function () {
    $this->actingAs($this->admin);

    Livewire::test(CreateStore::class)
        ->fillForm(storeFormData(['payment_credentials' => ['stripe' => ['publishable_key' => 'pk_live_abcdefghij0000']]]))
        ->call('create')
        ->assertHasFormErrors(['payment_credentials.stripe.secret_key']);

    expect(Store::count())->toBe(2);
});

it('soft deletes a store', function () {
    $this->actingAs($this->admin);

    Livewire::test(EditStore::class, ['record' => $this->otherStore->getRouteKey()])
        ->callAction(DeleteAction::class);

    expect($this->otherStore->fresh()->trashed())->toBeTrue();
});

it('keeps a store with organizations from being deleted', function () {
    Organization::factory()->for($this->store)->create();
    Organization::factory()->for($this->otherStore)->create()->delete();
    $this->actingAs($this->admin);

    Livewire::test(EditStore::class, ['record' => $this->store->getRouteKey()])
        ->assertActionDisabled(DeleteAction::class);

    Livewire::test(ListStores::class)
        ->assertActionDisabled(TestAction::make(DeleteAction::class)->table($this->store))
        ->selectTableRecords([$this->store, $this->otherStore])
        ->callAction(TestAction::make(DeleteBulkAction::class)->table()->bulk())
        ->assertNotified();

    expect($this->store->fresh()->trashed())->toBeFalse()
        ->and($this->otherStore->fresh()->trashed())->toBeTrue()
        ->and($this->admin->can('delete', $this->store))->toBeFalse();
});

it('counts the errors of each tab on its badge', function () {
    $this->actingAs($this->admin);

    Livewire::test(CreateStore::class)
        ->fillForm(storeFormData(['postal_code' => '12345', 'city' => '', 'phone' => '555']))
        ->call('create')
        ->assertHasFormErrors(['postal_code', 'city', 'phone'])
        ->tap(function ($component): void {
            preg_match_all('/fi-badge-label">\s*(\d+)/', $component->html(), $matches);
            expect($matches[1])->toBe(['1', '2']);
        });
});
