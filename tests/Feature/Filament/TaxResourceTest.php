<?php

use App\Actions\SyncRolesAndPermissions;
use App\Enums\Role;
use App\Filament\Resources\Categories\Pages\EditCategory;
use App\Filament\Resources\Taxes\Pages\CreateTax;
use App\Filament\Resources\Taxes\Pages\EditTax;
use App\Models\Category;
use App\Models\Tax;
use App\Models\User;
use Filament\Forms\Components\Repeater;
use Livewire\Livewire;

beforeEach(function () {
    SyncRolesAndPermissions::run();
    $this->admin = User::factory()->create()->assignRole(Role::SuperAdmin);
});

it('is closed to managers and store staff', function (Role $role) {
    $this->actingAs(User::factory()->create()->assignRole($role));

    $this->get(route('filament.admin.resources.taxes.index'))->assertForbidden();
})->with([Role::Manager, Role::StoreStaff]);

it('lists the taxes with their rate for a Super Admin', function () {
    Tax::factory()->create();
    $this->actingAs($this->admin);

    $this->get(route('filament.admin.resources.taxes.index'))->assertOk()->assertSee('TVQ')->assertSee('9,975');
    $this->get(route('filament.admin.resources.taxes.create'))->assertOk();
});

it('creates a tax from a rate typed with a comma, and shows it back the same way', function () {
    $this->actingAs($this->admin);

    Livewire::test(CreateTax::class)
        ->fillForm(['name_fr' => 'TVQ', 'name_en' => 'QST', 'rate' => '9,975'])
        ->call('create')
        ->assertHasNoFormErrors();

    $tax = Tax::sole();
    expect($tax->rate)->toBe('9.975');

    Livewire::test(EditTax::class, ['record' => $tax->getRouteKey()])
        ->assertSet('data.rate', '9,975')
        ->fillForm(['rate' => 'beaucoup'])
        ->call('save')
        ->assertHasFormErrors(['rate']);
});

it('sets which taxes a category carries, and from when', function () {
    $undoRepeaterFake = Repeater::fake();
    $category = Category::factory()->withSizes()->create();
    $tvq = Tax::factory()->create();
    $this->actingAs($this->admin);

    Livewire::test(EditCategory::class, ['record' => $category->getRouteKey()])
        ->fillForm(['tax_rules' => [
            ['tax_id' => $tvq->id, 'starts_on' => '2027-02-15', 'ends_on' => null],
            ['tax_id' => $tvq->id, 'starts_on' => '2027-03-01', 'ends_on' => null],
        ]])
        ->call('save')
        ->assertHasFormErrors(['tax_rules.1.starts_on'])
        ->fillForm(['tax_rules' => [
            ['tax_id' => $tvq->id, 'starts_on' => '2027-02-15', 'ends_on' => null],
        ]])
        ->call('save')
        ->assertHasNoFormErrors();

    $undoRepeaterFake();

    expect($category->taxRules()->sole())
        ->tax_id->toBe($tvq->id)
        ->starts_on->toDateString()->toBe('2027-02-15')
        ->ends_on->toBeNull();
});
