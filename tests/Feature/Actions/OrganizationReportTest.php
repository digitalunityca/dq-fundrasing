<?php

use App\Actions\Reports\BuildOrganizationReport;
use App\Actions\Reports\ExportOrganizationReport;
use App\Enums\CampaignStatus;
use App\Models\Campaign;
use App\Models\Order;
use App\Models\Payout;
use App\Models\Student;

beforeEach(function () {
    $this->campaign = Campaign::factory()->create(['status' => CampaignStatus::Scheduled, 'earned_percentage' => 15]);
    $this->alice = Student::factory()->for($this->campaign)->create(['code' => 'AAAAAA']);
    $this->bruno = Student::factory()->for($this->campaign)->create(['code' => 'BBBBBB']);
    Student::factory()->for($this->campaign)->create(['code' => 'CCCCCC']); // no sales

    $order = fn (string $state, ?Student $student, int $subtotal) => Order::factory()->{$state}()->create([
        'campaign_id' => $this->campaign->id,
        'student_id' => $student?->id,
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
    Order::factory()->create(['campaign_id' => $this->campaign->id, 'student_id' => $this->bruno->id]); // unpaid

    Payout::factory()->create(['campaign_id' => $this->campaign->id, 'amount_cents' => 1000]);
});

it('sums paid and picked-up sales before tax, per student code and without a code, with the organization\'s share', function () {
    $report = BuildOrganizationReport::run($this->campaign);

    // 3999 + 4999 + 3499 + 2000 = 14497 before tax; 15 % = 2174.55 → 2175.
    expect($report['orders_count'])->toBe(4)
        ->and($report['sales_cents'])->toBe(14497)
        ->and($report['earned_cents'])->toBe(2175)
        ->and($report['paid_out_cents'])->toBe(1000)
        ->and($report['balance_cents'])->toBe(1175)
        ->and($report['no_reference'])->toBe(['orders_count' => 1, 'sales_cents' => 2000, 'earned_cents' => 300])
        ->and($report['students']->all())->toBe([
            ['code' => 'AAAAAA', 'orders_count' => 2, 'sales_cents' => 8998, 'earned_cents' => 1350],
            ['code' => 'BBBBBB', 'orders_count' => 1, 'sales_cents' => 3499, 'earned_cents' => 525],
            ['code' => 'CCCCCC', 'orders_count' => 0, 'sales_cents' => 0, 'earned_cents' => 0],
        ]);

    expect(Campaign::query()->withEarnings()->find($this->campaign->id))
        ->earnedCents()->toBe(2175)
        ->balanceCents()->toBe(1175);
});

it('exports the report as a French CSV and a PDF', function () {
    $csv = ExportOrganizationReport::run($this->campaign, 'csv');

    expect($csv)->toStartWith("\u{FEFF}\"Code élève\";Commandes;")
        ->toContain('AAAAAA;2;89,98;13,50')
        ->toContain('"Sans code élève";1;20,00;3,00')
        ->toContain('Total;4;144,97;21,75')
        ->and(ExportOrganizationReport::run($this->campaign, 'pdf'))->toStartWith('%PDF');
});
