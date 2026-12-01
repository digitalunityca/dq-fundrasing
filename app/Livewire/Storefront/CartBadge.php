<?php

namespace App\Livewire\Storefront;

use App\Models\Campaign;
use App\Support\Cart;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * The cart button in the storefront header, refreshed whenever the cart
 * changes. Off a campaign's pages (home, content pages) it names the
 * campaign the cart belongs to.
 */
class CartBadge extends Component
{
    public Campaign $campaign;

    public bool $showCampaign = false;

    #[On('cart-updated')]
    public function refresh(): void {}

    public function render(): View
    {
        $cart = Cart::for($this->campaign);

        return view('livewire.storefront.cart-badge', ['count' => $cart->itemCount(), 'totalCents' => $cart->totalCents()]);
    }
}
