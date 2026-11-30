<?php

use App\Actions\SyncRolesAndPermissions;
use App\Enums\Role;
use App\Filament\Resources\Campaigns\Pages\ListCampaigns;
use App\Models\Campaign;
use App\Models\User;
use Filament\Forms\Components\DatePicker;
use Livewire\Livewire;

it('shows dates as day/month/year in tables', function () {
    SyncRolesAndPermissions::run();
    Campaign::factory()->create(['sale_starts_on' => '2027-03-01', 'sale_ends_on' => '2027-03-14']);
    $this->actingAs(User::factory()->create()->assignRole(Role::SuperAdmin));

    Livewire::test(ListCampaigns::class)->assertSee('01/03/2027 → 14/03/2027');
});

it('shows dates as day/month/year in date pickers', function () {
    expect(DatePicker::make('starts_on')->getDisplayFormat())->toBe('d/m/Y');
});
