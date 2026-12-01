<?php

namespace App\Actions\Reports;

use App\Models\Campaign;
use App\Models\Order;
use App\Models\Participant;
use App\Models\Payout;
use Illuminate\Support\Collection;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * What an organization earned from one campaign: total sales and sales per
 * participant (paid and picked-up orders, before tax), plus the orders given
 * to the organization in general, the organization's share at the campaign's
 * percentage of the total, and the payouts recorded so far. Every
 * participant is listed, even without sales.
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
     *     general: array{orders_count: int, sales_cents: int},
     *     participants: Collection<int, array{name: string, orders_count: int, sales_cents: int}>,
     *     payouts: Collection<int, Payout>,
     * }
     */
    public function handle(Campaign $campaign): array
    {
        $campaign->loadMissing(['organization', 'store']);

        $salesByParticipant = Order::query()
            ->where('campaign_id', $campaign->id)
            ->counted()
            ->selectRaw('participant_id, count(*) as orders_count, sum(subtotal_cents) as sales_cents')
            ->groupBy('participant_id')
            ->get()
            ->keyBy(fn (Order $row): string => (string) $row->participant_id);

        $line = fn (?Order $row): array => [
            'orders_count' => (int) ($row->orders_count ?? 0),
            'sales_cents' => (int) ($row->sales_cents ?? 0),
        ];

        $participants = $campaign->participants()->get()
            ->map(fn (Participant $participant): array => ['name' => $participant->name] + $line($salesByParticipant->get((string) $participant->id)));

        $salesCents = (int) $salesByParticipant->sum('sales_cents');
        $earnedCents = Campaign::shareOf($salesCents, $campaign->earned_percentage);
        $payouts = $campaign->payouts()->orderBy('paid_on')->get();
        $paidOutCents = (int) $payouts->sum('amount_cents');

        return [
            'campaign' => $campaign,
            'orders_count' => (int) $salesByParticipant->sum('orders_count'),
            'sales_cents' => $salesCents,
            'earned_cents' => $earnedCents,
            'paid_out_cents' => $paidOutCents,
            'balance_cents' => $earnedCents - $paidOutCents,
            'general' => $line($salesByParticipant->get('')),
            'participants' => $participants,
            'payouts' => $payouts,
        ];
    }
}
