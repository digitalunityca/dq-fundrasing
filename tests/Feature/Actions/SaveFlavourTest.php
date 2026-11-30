<?php

use App\Actions\Catalogue\SaveFlavour;
use App\Actions\SyncRolesAndPermissions;
use App\Enums\Role;
use App\Models\Flavour;
use App\Models\User;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    SyncRolesAndPermissions::run();
    $this->admin = User::factory()->create()->assignRole(Role::SuperAdmin);
});

it('creates and renames a flavour', function () {
    $flavour = SaveFlavour::run($this->admin, ['name_fr' => 'Pâte à biscuits', 'name_en' => 'Cookie Dough']);
    SaveFlavour::run($this->admin, ['name_fr' => 'Pâte à biscuits', 'name_en' => 'Cookie dough'], $flavour);

    expect($flavour->fresh()->name_en)->toBe('Cookie dough');
});

it('refuses a name another flavour has, ignoring accents and apostrophe style', function () {
    Flavour::factory()->create(['name_fr' => "Pâte à biscuits d'Oreo"]);

    SaveFlavour::run($this->admin, ['name_fr' => 'pate a biscuits d’oreo', 'name_en' => 'Oreo Cookie Dough']);
})->throws(ValidationException::class, 'Une autre saveur porte déjà ce nom.');
