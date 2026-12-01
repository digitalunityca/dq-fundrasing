<?php

namespace App\Livewire\Storefront;

use App\Enums\CampaignStatus;
use App\Models\Campaign;
use App\Models\CampaignDesign;
use App\Models\Category;
use App\Support\Cart;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * The campaign home: organization, message and, during the sale period,
 * 1. who the buyer supports (when the campaign has participants) and 2. the
 * campaign's designs grouped by category. Outside it, an info page.
 */
#[Layout('storefront.layout')]
class CampaignPage extends Component
{
    public Campaign $campaign;

    public function mount(Campaign $campaign): void
    {
        $this->campaign = $campaign;
    }

    public function add(int $campaignDesignId, int $sizeId, ?int $flavourId = null, int $quantity = 1): void
    {
        if (! $this->isSelling()) {
            return;
        }

        if (Cart::for($this->campaign)->add($campaignDesignId, $sizeId, $flavourId ?: null, max(1, $quantity))) {
            $this->dispatch('cart-updated');
        }
    }

    /** Step 1 when the campaign has participants: who the buyer supports, kept with the cart. */
    public function chooseParticipant(string $choice): void
    {
        if ($this->isSelling()) {
            Cart::for($this->campaign)->chooseParticipant($choice);
            $this->dispatch('cart-updated');
        }
    }

    /** Empties the other campaign's cart, so this campaign's products can be added. */
    public function emptyOtherCart(): void
    {
        $other = Cart::for($this->campaign)->otherCampaign();

        if ($other !== null) {
            Cart::for($other)->clear();
        }

        $this->dispatch('cart-updated');
    }

    public function isSelling(): bool
    {
        return $this->campaign->currentStatus() === CampaignStatus::Open;
    }

    /**
     * The campaign's designs grouped by category: categories in catalogue
     * order, designs in the order the Manager set for the campaign.
     *
     * @return Collection<int, array{category: Category, offers: Collection<int, CampaignDesign>}>
     */
    private function sections(): Collection
    {
        return $this->campaign->designs()
            ->with(['design.category.media', 'design.media', 'sizes', 'flavours'])
            ->get()
            ->groupBy(fn (CampaignDesign $offer): int => $offer->design->category_id)
            ->map(fn (Collection $offers): array => ['category' => $offers->first()->design->category, 'offers' => $offers->values()])
            ->sortBy(fn (array $section): array => [$section['category']->position, $section['category']->id])
            ->values();
    }

    /**
     * Up to two category photos of the products this campaign offers, for the hero.
     *
     * @return Collection<int, array{url: string, alt: string}>
     */
    private function heroPhotos(): Collection
    {
        return $this->campaign->designs()
            ->with('design.category.media')
            ->get()
            ->map(fn (CampaignDesign $offer): Category => $offer->design->category)
            ->unique('id')
            ->filter(fn (Category $category): bool => $category->hasMedia('image'))
            ->sortBy(fn (Category $category): array => [$category->position, $category->id])
            ->take(2)
            ->map(fn (Category $category): array => [
                'url' => $category->getFirstMediaUrl('image'),
                'alt' => $category->localized('name'),
            ])
            ->values();
    }

    public function render(): View
    {
        return view('livewire.storefront.campaign-page', [
            'status' => $this->campaign->currentStatus(),
            'heroPhotos' => $this->heroPhotos(),
            'sections' => $this->isSelling() ? $this->sections() : collect(),
            'cart' => $cart = Cart::for($this->campaign),
            'participants' => $this->isSelling() ? $cart->participantChoices() : collect(),
            'participantChoice' => $cart->participantChoice(),
            'otherCampaign' => $this->isSelling() ? $cart->otherCampaign() : null,
            'sellingCampaigns' => $this->isSelling() ? collect() : Campaign::query()
                ->whereCurrentStatus(CampaignStatus::Open)
                ->whereKeyNot($this->campaign->id)
                ->with(['organization.media', 'media'])
                ->orderBy('sale_ends_on')
                ->orderBy('name')
                ->get(),
        ])->title($this->campaign->organization->name.' · '.$this->campaign->name)
            ->layoutData(['fullBleed' => true]);
    }
}
