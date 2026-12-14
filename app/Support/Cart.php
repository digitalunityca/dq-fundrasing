<?php

namespace App\Support;

use App\Enums\CampaignStatus;
use App\Models\Campaign;
use App\Models\CampaignDesign;
use App\Models\Participant;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Collection;

/**
 * The buyer's cart for one campaign, kept in the session until checkout.
 * It only stores ids and quantities; lines are rebuilt from what the
 * campaign offers now, so anything no longer offered quietly drops out.
 */
class Cart
{
    /** The participant choice that credits the order to the organization in general. */
    public const string GENERAL = 'general';

    /** Guard against typos and overflow; not a sales limit. */
    public const int MAX_LINE_QUANTITY = 999;

    /** @var Collection<int, CampaignDesign>|null */
    private ?Collection $offers = null;

    public function __construct(private Campaign $campaign, private Session $session) {}

    public static function for(Campaign $campaign): self
    {
        return new self($campaign, session()->driver());
    }

    public static function key(int $campaignDesignId, int $sizeId, ?int $flavourId): string
    {
        return "{$campaignDesignId}-{$sizeId}-".($flavourId ?? 0);
    }

    /**
     * Adds to the line (or starts it). Returns false when the campaign
     * doesn't offer that combination, or when the cart already holds
     * another campaign's products: one order supports one campaign.
     */
    public function add(int $campaignDesignId, int $sizeId, ?int $flavourId = null, int $quantity = 1): bool
    {
        $key = self::key($campaignDesignId, $sizeId, $flavourId);

        if ($quantity < 1 || $this->otherCampaign() !== null || $this->resolve($key, 1) === null) {
            return false;
        }

        $quantities = $this->quantities();
        $quantities[$key] = min(self::MAX_LINE_QUANTITY, ($quantities[$key] ?? 0) + $quantity);
        $this->store($quantities);

        return true;
    }

    /** Sets a line's quantity; zero or less removes it. */
    public function update(string $key, int $quantity): void
    {
        $quantities = $this->quantities();

        if (! array_key_exists($key, $quantities)) {
            return;
        }

        if ($quantity < 1) {
            unset($quantities[$key]);
        } else {
            $quantities[$key] = min(self::MAX_LINE_QUANTITY, $quantity);
        }

        $this->store($quantities);
    }

    public function remove(string $key): void
    {
        $this->update($key, 0);
    }

    /**
     * The other campaign whose products are in the buyer's cart, if any.
     * All campaigns share one site, so this is what keeps a cart to a
     * single campaign.
     */
    public function otherCampaign(): ?Campaign
    {
        return self::activeCampaign(except: $this->campaign);
    }

    /**
     * The campaign whose cart holds products, if any, among those still
     * selling (a cart left on an ended campaign can't be ordered, so it
     * never blocks or shows).
     */
    public static function activeCampaign(?Campaign $except = null): ?Campaign
    {
        $campaignIds = collect((array) session()->get('cart', []))
            ->filter(fn (mixed $quantities, int|string $campaignId): bool => (int) $campaignId !== $except?->id && array_sum(array_map('intval', (array) $quantities)) > 0)
            ->keys();

        if ($campaignIds->isEmpty()) {
            return null;
        }

        return Campaign::query()
            ->whereKey($campaignIds->all())
            ->whereCurrentStatus(CampaignStatus::Open)
            ->with('organization')
            ->get()
            ->first(fn (Campaign $campaign): bool => ! self::for($campaign)->isEmpty());
    }

    /** Empties the cart, the participant choice and what the buyer entered in the checkout. */
    public function clear(): void
    {
        $this->session->forget([$this->sessionKey(), $this->participantSessionKey()]);
        (new CheckoutProgress($this->campaign, $this->session))->clear();
    }

    /**
     * Who the buyer can support, in the order shown: the organization in
     * general, then each participant by first name and last initial,
     * alphabetically. Empty when the campaign has no participants, since
     * there is nothing to choose.
     *
     * @return Collection<string, string>
     */
    public function participantChoices(): Collection
    {
        $participants = $this->campaign->participants()->get();

        if ($participants->isEmpty()) {
            return collect();
        }

        return collect([self::GENERAL => __('For the organization (general)')])
            ->union($participants->mapWithKeys(fn (Participant $participant): array => [(string) $participant->id => $participant->publicName()]));
    }

    /** Remembers who the buyer supports; ignored unless it is one of the choices. */
    public function chooseParticipant(?string $choice): void
    {
        if ($choice !== null && $this->participantChoices()->has($choice)) {
            $this->session->put($this->participantSessionKey(), $choice);
        } else {
            $this->session->forget($this->participantSessionKey());
        }
    }

    /** The buyer's choice while it is still one of the campaign's (a removed name drops out). */
    public function participantChoice(): ?string
    {
        $choice = $this->session->get($this->participantSessionKey());

        return is_string($choice) && $this->participantChoices()->has($choice) ? $choice : null;
    }

    /** The participant the order is credited to, or null for the organization in general. */
    public function participantId(): ?int
    {
        $choice = $this->participantChoice();

        return $choice !== null && ctype_digit($choice) ? (int) $choice : null;
    }

    /** "Marie T." or "For the organization (general)"; null until the buyer chooses. */
    public function participantLabel(): ?string
    {
        $choice = $this->participantChoice();

        return $choice === null ? null : $this->participantChoices()->get($choice);
    }

    /** @return Collection<int, CartLine> */
    public function lines(): Collection
    {
        return collect($this->quantities())
            ->map(fn (int $quantity, string $key): ?CartLine => $this->resolve($key, $quantity))
            ->filter()
            ->values();
    }

    public function isEmpty(): bool
    {
        return $this->lines()->isEmpty();
    }

    public function itemCount(): int
    {
        return $this->lines()->sum(fn (CartLine $line): int => $line->quantity);
    }

    public function subtotalCents(): int
    {
        return $this->lines()->sum(fn (CartLine $line): int => $line->totalCents());
    }

    /**
     * The taxes the order would carry if placed today, from the taxes each
     * category carries today.
     *
     * @return Collection<int, TaxLine>
     */
    public function taxLines(): Collection
    {
        return self::taxLinesFor($this->lines());
    }

    /**
     * @param  Collection<int, CartLine>  $lines
     * @return Collection<int, TaxLine>
     */
    public static function taxLinesFor(Collection $lines): Collection
    {
        $subtotalByCategory = [];

        foreach ($lines as $line) {
            $categoryId = $line->size->category_id;
            $subtotalByCategory[$categoryId] = ($subtotalByCategory[$categoryId] ?? 0) + $line->totalCents();
        }

        return SalesTax::on($subtotalByCategory, today());
    }

    public function taxCents(): int
    {
        return $this->taxLines()->sum(fn (TaxLine $line): int => $line->amountCents);
    }

    public function totalCents(): int
    {
        return $this->subtotalCents() + $this->taxCents();
    }

    private function resolve(string $key, int $quantity): ?CartLine
    {
        if (! preg_match('/^(\d+)-(\d+)-(\d+)$/', $key, $ids)) {
            return null;
        }

        [, $campaignDesignId, $sizeId, $flavourId] = array_map('intval', $ids);

        $offer = $this->offers()->get($campaignDesignId);
        $size = $offer?->sizes->firstWhere('id', $sizeId);

        if ($offer === null || $size === null) {
            return null;
        }

        $flavour = null;

        if ($offer->flavours->isNotEmpty()) {
            $flavour = $offer->flavours->firstWhere('id', $flavourId);

            if ($flavour === null) {
                return null;
            }
        } elseif ($flavourId !== 0) {
            return null;
        }

        return new CartLine($key, $offer, $size, $flavour, $quantity);
    }

    /** @return Collection<int, CampaignDesign> keyed by id */
    private function offers(): Collection
    {
        return $this->offers ??= $this->campaign->designs()
            ->with(['design.category', 'design.media', 'sizes', 'flavours'])
            ->get()
            ->keyBy('id');
    }

    /** @return array<string, int> */
    private function quantities(): array
    {
        return array_map('intval', (array) $this->session->get($this->sessionKey(), []));
    }

    /** @param  array<string, int>  $quantities */
    private function store(array $quantities): void
    {
        $this->session->put($this->sessionKey(), $quantities);
    }

    private function sessionKey(): string
    {
        return "cart.{$this->campaign->id}";
    }

    private function participantSessionKey(): string
    {
        return "cart_participant.{$this->campaign->id}";
    }
}
