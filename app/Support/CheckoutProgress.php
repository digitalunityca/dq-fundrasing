<?php

namespace App\Support;

use App\Models\Campaign;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Crypt;

/**
 * What the buyer has entered so far in the checkout of one campaign, so a
 * refresh, a closed tab or a restarted browser brings them back to the
 * step they reached with their entries filled in. It lives in the session
 * next to the cart (and ends with it), encrypted since it holds personal
 * data. Card details never pass through here: Stripe keeps those.
 */
class CheckoutProgress
{
    /** The buyer's fields that are kept; the robot check is never kept. */
    public const array FIELDS = [
        'firstName', 'lastName', 'email', 'phone', 'pickupDate',
        'billingAddress', 'billingUnit', 'billingCity', 'billingProvince', 'billingPostalCode',
    ];

    public function __construct(private Campaign $campaign, private Session $session) {}

    public static function for(Campaign $campaign): self
    {
        return new self($campaign, session()->driver());
    }

    /**
     * @return array{fields: array<string, string>, step: int, order_id: int|null}
     */
    public function get(): array
    {
        $stored = $this->session->get($this->sessionKey());
        $data = [];

        if (is_string($stored)) {
            try {
                $data = (array) Crypt::decrypt($stored);
            } catch (DecryptException) {
                $data = [];
            }
        }

        return [
            'fields' => array_map('strval', Arr::only((array) ($data['fields'] ?? []), self::FIELDS)),
            'step' => max(1, min(3, (int) ($data['step'] ?? 1))),
            'order_id' => isset($data['order_id']) ? (int) $data['order_id'] : null,
        ];
    }

    /** @param  array<string, string>  $fields */
    public function save(array $fields, int $step, ?int $orderId): void
    {
        $this->session->put($this->sessionKey(), Crypt::encrypt([
            'fields' => array_map('strval', Arr::only($fields, self::FIELDS)),
            'step' => $step,
            'order_id' => $orderId,
        ]));
    }

    public function clear(): void
    {
        $this->session->forget($this->sessionKey());
    }

    public function sessionKey(): string
    {
        return "checkout.{$this->campaign->id}";
    }
}
