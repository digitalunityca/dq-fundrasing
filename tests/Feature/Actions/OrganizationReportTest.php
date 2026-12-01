<?php

use App\Actions\Reports\BuildOrganizationReport;
use App\Actions\Reports\ExportOrganizationReport;
use App\Enums\CampaignStatus;
use App\Models\Campaign;
use App\Models\Order;
use App\Models\Participant;
use App\Models\Payout;

beforeEach(function () {
    $this->campaign = Campaign::factory()->create(['status' => CampaignStatus::Scheduled, 'earned_percentage' => 15]);
    $this->alice = Participant::factory()->for($this->campaign)->create(['name' => 'Alice Roy']);
    $this->bruno = Participant::factory()->for($this->campaign)->create(['name' => 'Bruno Gagnon']);
    Participant::factory()->for($this->campaign)->create(['name' => 'Chloé Tremblay']); // no sales

    $order = fn (string $state, ?Participant $participant, int $subtotal) => Order::factory()->{$state}()->create([
        'campaign_id' => $this->campaign->id,
        'participant_id' => $participant?->id,
        'subtotal_cents' => $subtotal,
        'tax_cents' => 500,
        'total_cents' => $subtotal + 500,
    ]);

    $order('paid', $this->alice, 3999);
    $order('pickedUp', $this->alice, 4999);
    $order('paid', $this->bruno, 3499);
    $order('refunded', $this->bruno, 9999);
    $order('cancelled', $this->alice, 9999);
    $order('paid', null, 2000);
    Order::factory()->create(['campaign_id' => $this->campaign->id, 'participant_id' => $this->bruno->id]); // unpaid

    Payout::factory()->create(['campaign_id' => $this->campaign->id, 'amount_cents' => 1000]);
});

it('sums paid and picked-up sales before tax, per participant and for the organization in general, with the organization\'s share', function () {
    $report = BuildOrganizationReport::run($this->campaign);

    // 3999 + 4999 + 3499 + 2000 = 14497 before tax; 15 % = 2174.55 → 2175.
    expect($report['orders_count'])->toBe(4)
        ->and($report['sales_cents'])->toBe(14497)
        ->and($report['earned_cents'])->toBe(2175)
        ->and($report['paid_out_cents'])->toBe(1000)
        ->and($report['balance_cents'])->toBe(1175)
        ->and($report['general'])->toBe(['orders_count' => 1, 'sales_cents' => 2000])
        ->and($report['participants']->all())->toBe([
            ['name' => 'Alice Roy', 'orders_count' => 2, 'sales_cents' => 8998],
            ['name' => 'Bruno Gagnon', 'orders_count' => 1, 'sales_cents' => 3499],
            ['name' => 'Chloé Tremblay', 'orders_count' => 0, 'sales_cents' => 0],
        ]);

    expect(Campaign::query()->withEarnings()->find($this->campaign->id))
        ->earnedCents()->toBe(2175)
        ->balanceCents()->toBe(1175);
});

it('exports the report as a French CSV and a PDF', function () {
    $csv = ExportOrganizationReport::run($this->campaign, 'csv');

    expect($csv)->toStartWith("\u{FEFF}Participant;Commandes;")
        ->toContain('"Alice Roy";2;89,98;')
        ->toContain('Général;1;20,00;')
        ->toContain('Total;4;144,97;21,75')
        ->and(ExportOrganizationReport::run($this->campaign, 'pdf'))->toStartWith('%PDF');
});
