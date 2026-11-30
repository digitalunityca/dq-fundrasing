<?php

use App\Actions\Catalogue\SaveDesign;
use App\Actions\SyncRolesAndPermissions;
use App\Enums\Role;
use App\Models\Category;
use App\Models\Design;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    SyncRolesAndPermissions::run();
    $this->admin = User::factory()->create()->assignRole(Role::SuperAdmin);
    $this->category = Category::factory()->create();
});

it('creates a design with cleaned-up names', function () {
    $design = SaveDesign::run($this->admin, [
        'category_id' => $this->category->id,
        'name_fr' => '  Arc-en-ciel ',
        'name_en' => 'Rainbow',
        'description_fr' => '   ',
    ]);

    expect($design->fresh())
        ->name_fr->toBe('Arc-en-ciel')
        ->description_fr->toBeNull()
        ->category_id->toBe($this->category->id);
});

it('refuses a name another design of the category has, but allows it in another category', function () {
    Design::factory()->for($this->category)->create(['name_fr' => 'Arc-en-ciel']);
    $data = ['name_fr' => 'arc-en-CIEL', 'name_en' => 'Rainbow'];

    expect(fn () => SaveDesign::run($this->admin, $data + ['category_id' => $this->category->id]))
        ->toThrow(ValidationException::class, 'Cette catégorie a déjà un design portant ce nom.');

    expect(SaveDesign::run($this->admin, $data + ['category_id' => Category::factory()->create()->id])->exists)->toBeTrue();
});

it('refuses an archived category', function () {
    $this->category->delete();

    SaveDesign::run($this->admin, ['category_id' => $this->category->id, 'name_fr' => 'Arc-en-ciel', 'name_en' => 'Rainbow']);
})->throws(ValidationException::class);

it('is reserved to whoever manages the catalogue', function () {
    SaveDesign::run(User::factory()->create()->assignRole(Role::Manager), ['category_id' => $this->category->id, 'name_fr' => 'A', 'name_en' => 'A']);
})->throws(AuthorizationException::class);

it('puts a new design, or one moved to another category, last in its category', function () {
    Design::factory()->for($this->category)->create(['position' => 4]);
    $other = Category::factory()->create();

    $design = SaveDesign::run($this->admin, ['category_id' => $this->category->id, 'name_fr' => 'Arc-en-ciel', 'name_en' => 'Rainbow', 'is_active' => false]);
    expect($design)->position->toBe(5)->is_active->toBeFalse();

    SaveDesign::run($this->admin, ['category_id' => $other->id, 'name_fr' => 'Arc-en-ciel', 'name_en' => 'Rainbow'], $design);
    expect($design->fresh()->position)->toBe(1);
});
