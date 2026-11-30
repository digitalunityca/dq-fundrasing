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
 * The campaign home: school, message and, during the sale period, the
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

    public function updateQuantity(string $key, int $quantity): void
    {
        Cart::for($this->campaign)->update($key, $quantity);
    }

    public function remove(string $key): void
    {
        Cart::for($this->campaign)->remove($key);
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

    public function render(): View
    {
        return view('livewire.storefront.campaign-page', [
            'status' => $this->campaign->currentStatus(),
            'sections' => $this->isSelling() ? $this->sections() : collect(),
            'cart' => Cart::for($this->campaign),
        ])->title($this->campaign->school->name.' · '.$this->campaign->name);
    }
}
