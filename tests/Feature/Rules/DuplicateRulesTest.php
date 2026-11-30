<?php

use App\Models\School;
use App\Models\Store;
use App\Models\User;
use App\Rules\UniqueSchoolName;
use App\Rules\UniqueUserEmail;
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

    expect(errorFor(new UniqueUserEmail, '  MARIE@Example.com '))->toBe('Another user already has this email.');
});

it('asks to restore an archived user instead of reusing their email', function () {
    User::factory()->create(['email' => 'marie@example.com'])->delete();

    expect(errorFor(new UniqueUserEmail, 'marie@example.com'))
        ->toBe('An archived user already has this email. Restore that user instead.');
});

it('lets a user keep their own email', function () {
    $user = User::factory()->create(['email' => 'marie@example.com']);

    expect(errorFor(new UniqueUserEmail($user), 'Marie@example.com'))->toBeNull();
});

it('treats school names that differ by accents, case, spaces or apostrophes as the same', function (string $typed) {
    $school = School::factory()->create(['name' => "École Pierre-D'Iberville"]);

    expect(errorFor(new UniqueSchoolName($school->store_id), $typed))->toBe('This store already has a school with this name.');
})->with(["ecole pierre-d'iberville", 'ÉCOLE  PIERRE-D’IBERVILLE', ' Ecole Pierre-D’Iberville ']);

it('allows the same school name in another store', function () {
    School::factory()->create(['name' => 'École Laurier']);

    expect(errorFor(new UniqueSchoolName(Store::factory()->create()->id), 'École Laurier'))->toBeNull();
});

it('asks to restore an archived school instead of creating it again', function () {
    $school = School::factory()->create(['name' => 'École Laurier']);
    $school->delete();

    expect(errorFor(new UniqueSchoolName($school->store_id), 'Ecole Laurier'))
        ->toBe('An archived school in this store already has this name. Restore it instead.');
});

it('lets a school keep its own name', function () {
    $school = School::factory()->create(['name' => 'École Laurier']);

    expect(errorFor(new UniqueSchoolName($school->store_id, $school), 'école laurier'))->toBeNull();
});

it('explains duplicates in French', function () {
    app()->setLocale('fr');
    $school = School::factory()->create(['name' => 'École Laurier']);

    expect(errorFor(new UniqueSchoolName($school->store_id), 'ecole laurier'))
        ->toBe('Cette succursale a déjà une école portant ce nom.');
});
