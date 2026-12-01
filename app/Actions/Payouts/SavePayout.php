<?php

namespace App\Actions\Payouts;

use App\Enums\CampaignStatus;
use App\Enums\PayoutMethod;
use App\Models\Campaign;
use App\Models\Payout;
use App\Models\User;
use App\Support\Money;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Records or changes a payout to an organization. A Manager can only record
 * payouts for the campaigns of their own stores, and never for a draft.
 */
class SavePayout
{
    use AsAction;

    /**
     * @param  array{campaign_id: int|string, amount: string|float|int, paid_on: string, method: string|PayoutMethod, reference?: ?string, note?: ?string}  $data
     */
    public function handle(User $actor, array $data, ?Payout $payout = null): Payout
    {
        $payout ??= new Payout;

        if ($payout->exists && ! $actor->canAccessStore($payout->store_id)) {
            throw new AuthorizationException(__('This payout belongs to a store you do not manage.'));
        }

        $campaign = filled($data['campaign_id'] ?? null) ? Campaign::find($data['campaign_id']) : null;

        if ($campaign !== null && ! $actor->canAccessStore($campaign->store_id)) {
            throw new AuthorizationException(__('You can only record payouts for your own stores.'));
        }

        $data['amount'] = Money::normalize($data['amount'] ?? null);

        Validator::make($data, [
            'campaign_id' => ['required', 'integer', Rule::exists('campaigns', 'id')->whereNull('deleted_at')->whereNot('status', CampaignStatus::Draft->value)],
            'amount' => ['required', 'numeric', 'gt:0', 'max:1000000', 'decimal:0,2'],
            'paid_on' => ['required', 'date', 'before_or_equal:today'],
            'method' => ['required', Rule::enum(PayoutMethod::class)],
            'reference' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:2000'],
        ], [
            'campaign_id.exists' => __('Payouts can only be recorded for published campaigns.'),
        ], [
            'amount' => __('Amount'),
            'paid_on' => __('Payment date'),
        ])->validate();

        $payout->fill([
            'campaign_id' => (int) $data['campaign_id'],
            'amount_cents' => Money::toCents($data['amount']),
            'paid_on' => $data['paid_on'],
            'method' => $data['method'],
            'reference' => filled($data['reference'] ?? null) ? trim($data['reference']) : null,
            'note' => filled($data['note'] ?? null) ? trim($data['note']) : null,
        ]);
        $payout->recorded_by ??= $actor->id;
        $payout->save();

        return $payout;
    }
}
