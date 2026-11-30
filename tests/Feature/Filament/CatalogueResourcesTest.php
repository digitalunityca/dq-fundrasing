<?php

use App\Actions\SyncRolesAndPermissions;
use App\Enums\Role;
use App\Filament\Resources\Categories\Pages\CreateCategory;
use App\Filament\Resources\Categories\Pages\EditCategory;
use App\Filament\Resources\Categories\Pages\ListCategories;
use App\Filament\Resources\Designs\Pages\CreateDesign;
use App\Filament\Resources\Designs\Pages\ListDesigns;
use App\Filament\Resources\Flavours\Pages\CreateFlavour;
use App\Models\Category;
use App\Models\Design;
use App\Models\Flavour;
use App\Models\User;
use Database\Seeders\CatalogueSeeder;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\Testing\TestAction;
use Filament\Forms\Components\Repeater;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    SyncRolesAndPermissions::run();
    $this->admin = User::factory()->create()->assignRole(Role::SuperAdmin);
});

it('is closed to managers and store staff', function (Role $role) {
    $this->actingAs(User::factory()->create()->assignRole($role));

    foreach (['categories', 'designs', 'flavours'] as $resource) {
        $this->get(route("filament.admin.resources.{$resource}.index"))->assertForbidden();
    }
})->with([Role::Manager, Role::StoreStaff]);

it('opens every catalogue page for a Super Admin', function () {
    $this->seed(CatalogueSeeder::class);
    $this->actingAs($this->admin);

    foreach (['categories', 'designs', 'flavours'] as $resource) {
        $this->get(route("filament.admin.resources.{$resource}.index"))->assertOk();
        $this->get(route("filament.admin.resources.{$resource}.create"))->assertOk();
    }

    $this->get(route('filament.admin.resources.categories.edit', Category::first()))->assertOk()->assertSee('34,99');
    $this->get(route('filament.admin.resources.designs.edit', Design::first()))->assertOk();
});

it('creates a category with sizes, flavours and a picture', function () {
    Storage::fake('public');
    $undoRepeaterFake = Repeater::fake();
    $flavour = Flavour::factory()->create();
    $this->actingAs($this->admin);

    Livewire::test(CreateCategory::class)
        ->fillForm([
            'name_fr' => 'Gâteaux Blizzard',
            'name_en' => 'Blizzard Cakes',
            'flavour_ids' => [$flavour->id],
            'image' => [UploadedFile::fake()->image('blizzard.jpg', 800, 800)],
            'sizes' => [
                ['name_fr' => '8 po rond', 'name_en' => '8" round', 'price' => '39,99'],
                ['name_fr' => '10 po rond', 'name_en' => '10" round', 'price' => '49,99'],
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $undoRepeaterFake();
    $category = Category::sole();

    expect($category->sizes->pluck('price_cents')->all())->toBe([3999, 4999])
        ->and($category->flavours->modelKeys())->toBe([$flavour->id])
        ->and($category->getFirstMedia('image')->hasGeneratedConversion('card'))->toBeTrue()
        ->and($category->getFirstMedia('image')->disk)->toBe('public');
});

it('flags two sizes with the same name in the form', function () {
    $undoRepeaterFake = Repeater::fake();
    $this->actingAs($this->admin);

    Livewire::test(CreateCategory::class)
        ->fillForm([
            'name_fr' => 'Gâteaux Blizzard',
            'name_en' => 'Blizzard Cakes',
            'sizes' => [
                ['name_fr' => '8 po rond', 'name_en' => '8" round', 'price' => '39,99'],
                ['name_fr' => '8 PO rond', 'name_en' => '10" round', 'price' => 'gratuit'],
            ],
        ])
        ->call('create')
        ->assertHasFormErrors(['sizes.1.name_fr', 'sizes.1.price']);

    $undoRepeaterFake();
    expect(Category::count())->toBe(0);
});

it('fills the edit form with the sizes and saves changes', function () {
    $category = Category::factory()->withSizes()->create();
    $this->actingAs($this->admin);

    Livewire::test(EditCategory::class, ['record' => $category->getRouteKey()])
        ->tap(function ($component) {
            $sizes = array_values($component->get('data.sizes'));
            expect(array_column($sizes, 'price'))->toBe(['39,99', '49,99']);
        })
        ->fillForm(['name_en' => 'Ice Cream Cakes'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($category->fresh()->name_en)->toBe('Ice Cream Cakes')
        ->and($category->sizes()->count())->toBe(2);
});

it('keeps a category with designs from being archived', function () {
    $category = Category::factory()->create();
    Design::factory()->for($category)->create();
    $empty = Category::factory()->create();
    $this->actingAs($this->admin);

    Livewire::test(ListCategories::class)
        ->assertActionDisabled(TestAction::make(DeleteAction::class)->table($category))
        ->callAction(TestAction::make(DeleteAction::class)->table($empty));

    expect($category->fresh()->trashed())->toBeFalse()
        ->and($empty->fresh()->trashed())->toBeTrue();
});

it('restores a design only once its category is back', function () {
    $design = Design::factory()->create();
    $design->delete();
    $design->category->delete();
    $this->actingAs($this->admin);

    Livewire::test(ListDesigns::class)
        ->filterTable('trashed', true)
        ->assertActionDisabled(TestAction::make(RestoreAction::class)->table($design));
});

it('refuses a duplicate design name in the same category', function () {
    $design = Design::factory()->create(['name_fr' => 'Arc-en-ciel']);
    $this->actingAs($this->admin);

    Livewire::test(CreateDesign::class)
        ->fillForm(['category_id' => $design->category_id, 'name_fr' => 'ARC-EN-CIEL', 'name_en' => 'Rainbow'])
        ->call('create')
        ->assertHasFormErrors(['name_fr' => 'Cette catégorie a déjà un design portant ce nom.']);
});

it('creates a flavour without a picture', function () {
    $this->actingAs($this->admin);

    Livewire::test(CreateFlavour::class)
        ->fillForm(['name_fr' => 'Pâte à biscuits', 'name_en' => 'Cookie Dough'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Flavour::sole()->name_en)->toBe('Cookie Dough');
});

it('lists active designs by default and hides inactive ones until asked', function () {
    $active = Design::factory()->create();
    $inactive = Design::factory()->create(['is_active' => false]);
    $this->actingAs($this->admin);

    Livewire::test(ListDesigns::class)
        ->assertCanSeeTableRecords([$active])
        ->assertCanNotSeeTableRecords([$inactive])
        ->filterTable('is_active', false)
        ->assertCanSeeTableRecords([$inactive]);
});
