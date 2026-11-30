<?php

namespace App\Support;

use App\Models\Campaign;
use App\Models\CampaignDesign;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Collection;

/**
 * The buyer's cart for one campaign, kept in the session until checkout.
 * It only stores ids and quantities; lines are rebuilt from what the
 * campaign offers now, so anything no longer offered quietly drops out.
 */
class Cart
{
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

    /** Adds to the line (or starts it). Returns false when the campaign doesn't offer that combination. */
    public function add(int $campaignDesignId, int $sizeId, ?int $flavourId = null, int $quantity = 1): bool
    {
        $key = self::key($campaignDesignId, $sizeId, $flavourId);

        if ($quantity < 1 || $this->resolve($key, 1) === null) {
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

    public function clear(): void
    {
        $this->session->forget($this->sessionKey());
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

    /** Always 0 in v1, until the accountant says otherwise. */
    public function taxCents(): int
    {
        return 0;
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
}
