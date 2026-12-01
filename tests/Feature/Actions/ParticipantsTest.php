<?php

use App\Actions\Participants\AddParticipants;
use App\Actions\Participants\RenameParticipant;
use App\Actions\SyncRolesAndPermissions;
use App\Enums\Role;
use App\Models\Campaign;
use App\Models\Order;
use App\Models\Organization;
use App\Models\Participant;
use App\Models\Store;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    SyncRolesAndPermissions::run();
    $this->store = Store::factory()->create();
    $this->manager = User::factory()->create()->assignRole(Role::Manager);
    $this->manager->stores()->attach($this->store);
    $this->campaign = Campaign::factory()->for(Organization::factory()->for($this->store))->create();
});

it('adds one participant per pasted line, skipping blanks and names already there', function () {
    Participant::factory()->for($this->campaign)->create(['name' => 'Marie-Ève Tremblay']);

    $added = AddParticipants::run($this->manager, $this->campaign, "  Léo   Gagnon \n\nmarie-eve tremblay\nLÉO GAGNON\r\nO’Neil Smith");

    expect($added->pluck('name')->all())->toBe(['Léo Gagnon', "O'Neil Smith"])
        ->and($this->campaign->participants()->pluck('name')->all())->toBe(['Léo Gagnon', 'Marie-Ève Tremblay', "O'Neil Smith"]);
});

it('refuses an empty list or a name that is too long', function (string $names) {
    AddParticipants::run($this->manager, $this->campaign, $names);
})->with(["\n  \n", str_repeat('a', AddParticipants::MAX_NAME_LENGTH + 1)])->throws(ValidationException::class);

it('refuses to add participants to a campaign of another store', function () {
    AddParticipants::run($this->manager, Campaign::factory()->create(), 'Léo Gagnon');
})->throws(AuthorizationException::class);

it('renames a participant, but not to a name already in the campaign', function () {
    $leo = Participant::factory()->for($this->campaign)->create(['name' => 'Leo Gagnon']);
    Participant::factory()->for($this->campaign)->create(['name' => 'Marie Roy']);

    expect(RenameParticipant::run($this->manager, $leo, ' Léo  Gagnon ')->name)->toBe('Léo Gagnon')
        ->and(fn () => RenameParticipant::run($this->manager, $leo, 'MARIE ROY'))->toThrow(ValidationException::class);
});

it('only lets a participant without orders be removed', function () {
    $withOrder = Participant::factory()->for($this->campaign)->create();
    Order::factory()->forParticipant($withOrder)->create();
    $withoutOrder = Participant::factory()->for($this->campaign)->create();

    expect($this->manager->can('delete', $withOrder))->toBeFalse()
        ->and($this->manager->can('delete', $withoutOrder))->toBeTrue();
});

it('shows only the first name and last initial to the public', function (string $name, string $public) {
    expect(Participant::factory()->make(['name' => $name])->publicName())->toBe($public);
})->with([
    ['Marie-Ève Tremblay Roy', 'Marie-Ève R.'],
    ['léo gagnon', 'léo G.'],
    ['Zoé', 'Zoé'],
]);
