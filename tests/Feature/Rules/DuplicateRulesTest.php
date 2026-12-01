<?php

use App\Models\Organization;
use App\Models\Store;
use App\Models\User;
use App\Rules\NotTaken;
use Illuminate\Support\Facades\Validator;

beforeEach(function () {
    app()->setLocale('en');
});

function errorFor(object $rule, string $value): ?string
{
    return Validator::make(['field' => $value], ['field' => [$rule]])->errors()->first('field') ?: null;
}

it('treats emails that differ only by case or spaces as the same', function () {
    User::factory()->create(['email' => 'marie@example.com']);

    expect(errorFor(NotTaken::userEmail(), '  MARIE@Example.com '))->toBe('Another user already has this email.');
});

it('asks to restore an archived user instead of reusing their email', function () {
    User::factory()->create(['email' => 'marie@example.com'])->delete();

    expect(errorFor(NotTaken::userEmail(), 'marie@example.com'))
        ->toBe('An archived user already has this email. Restore that user instead.');
});

it('lets a user keep their own email', function () {
    $user = User::factory()->create(['email' => 'marie@example.com']);

    expect(errorFor(NotTaken::userEmail($user), 'Marie@example.com'))->toBeNull();
});

it('treats organization names that differ by accents, case, spaces or apostrophes as the same', function (string $typed) {
    $organization = Organization::factory()->create(['name' => "École Pierre-D'Iberville"]);

    expect(errorFor(NotTaken::organizationName($organization->store_id), $typed))->toBe('This store already has an organization with this name.');
})->with(["ecole pierre-d'iberville", 'ÉCOLE  PIERRE-D’IBERVILLE', ' Ecole Pierre-D’Iberville ']);

it('allows the same organization name in another store', function () {
    Organization::factory()->create(['name' => 'École Laurier']);

    expect(errorFor(NotTaken::organizationName(Store::factory()->create()->id), 'École Laurier'))->toBeNull();
});

it('asks to restore an archived organization instead of creating it again', function () {
    $organization = Organization::factory()->create(['name' => 'École Laurier']);
    $organization->delete();

    expect(errorFor(NotTaken::organizationName($organization->store_id), 'Ecole Laurier'))
        ->toBe('An archived organization in this store already has this name. Restore it instead.');
});

it('lets an organization keep its own name', function () {
    $organization = Organization::factory()->create(['name' => 'École Laurier']);

    expect(errorFor(NotTaken::organizationName($organization->store_id, $organization), 'école laurier'))->toBeNull();
});

it('explains duplicates in French', function () {
    app()->setLocale('fr');
    $organization = Organization::factory()->create(['name' => 'École Laurier']);

    expect(errorFor(NotTaken::organizationName($organization->store_id), 'ecole laurier'))
        ->toBe('Cette succursale a déjà un organisme portant ce nom.');
});
