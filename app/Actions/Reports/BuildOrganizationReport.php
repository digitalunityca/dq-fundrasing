<?php

namespace App\Actions\Reports;

use App\Models\Campaign;
use App\Models\Order;
use App\Models\Payout;
use App\Models\Student;
use Illuminate\Support\Collection;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * What an organization earned from one campaign: total sales and sales per student
 * code (paid and picked-up orders, before tax), the organization's share at the
 * campaign's percentage, and the payouts recorded so far. Every code is
 * listed, even without sales, so the organization can match all its students.
 *
 * The earned total is computed on the campaign's total sales; each code's
 * share is rounded on its own, so the lines can differ from it by a cent.
 */
class BuildOrganizationReport
{
    use AsAction;

    /**
     * @return array{
     *     campaign: Campaign,
     *     orders_count: int,
     *     sales_cents: int,
     *     earned_cents: int,
     *     paid_out_cents: int,
     *     balance_cents: int,
     *     no_reference: array{orders_count: int, sales_cents: int, earned_cents: int},
     *     students: Collection<int, array{code: string, orders_count: int, sales_cents: int, earned_cents: int}>,
     *     payouts: Collection<int, Payout>,
     * }
     */
    public function handle(Campaign $campaign): array
    {
        $campaign->loadMissing(['organization', 'store']);

        $salesByStudent = Order::query()
            ->where('campaign_id', $campaign->id)
            ->counted()
            ->selectRaw('student_id, count(*) as orders_count, sum(subtotal_cents) as sales_cents')
            ->groupBy('student_id')
            ->get()
            ->keyBy(fn (Order $row): string => (string) $row->student_id);

        $line = fn (?Order $row): array => [
            'orders_count' => (int) ($row->orders_count ?? 0),
            'sales_cents' => (int) ($row->sales_cents ?? 0),
            'earned_cents' => Campaign::shareOf((int) ($row->sales_cents ?? 0), $campaign->earned_percentage),
        ];

        $students = $campaign->students()->orderBy('code')->get()
            ->map(fn (Student $student): array => ['code' => $student->code] + $line($salesByStudent->get((string) $student->id)));

        $salesCents = (int) $salesByStudent->sum('sales_cents');
        $earnedCents = Campaign::shareOf($salesCents, $campaign->earned_percentage);
        $payouts = $campaign->payouts()->orderBy('paid_on')->get();
        $paidOutCents = (int) $payouts->sum('amount_cents');

        return [
            'campaign' => $campaign,
            'orders_count' => (int) $salesByStudent->sum('orders_count'),
            'sales_cents' => $salesCents,
            'earned_cents' => $earnedCents,
            'paid_out_cents' => $paidOutCents,
            'balance_cents' => $earnedCents - $paidOutCents,
            'no_reference' => $line($salesByStudent->get('')),
            'students' => $students,
            'payouts' => $payouts,
        ];
    }
}
