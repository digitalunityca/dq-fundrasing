<?php

namespace App\Livewire\Storefront;

use App\Actions\Storefront\ConfirmPayment;
use App\Enums\OrderStatus;
use App\Models\Campaign;
use App\Models\Order;
use App\Payments\PaymentConnectors;
use App\Support\Cart;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Throwable;

/**
 * The buyer's order page, reached through a signed link (Stripe's return
 * and the confirmation email). On return it asks Stripe whether the
 * checkout is paid; until then it shows "payment pending" and checks again.
 */
#[Layout('storefront.layout')]
class ConfirmationPage extends Component
{
    public Campaign $campaign;

    public Order $order;

    public function mount(Campaign $campaign, Order $order): void
    {
        abort_unless(request()->hasValidSignatureWhileIgnoring(['session_id']) && $order->campaign_id === $campaign->id, 404);

        $this->campaign = $campaign;
        $this->order = $order;

        $sessionId = request()->query('session_id');

        if (is_string($sessionId) && $order->status === OrderStatus::PendingPayment) {
            $this->confirmFromProvider($sessionId);
        }

        Cart::for($campaign)->clear();
    }

    /** Polled while the payment is pending, in case the webhook is slow. */
    public function refreshStatus(): void
    {
        $this->order->refresh();
    }

    private function confirmFromProvider(string $sessionId): void
    {
        $payment = $this->order->payments()->where('external_id', $sessionId)->first();

        if ($payment === null) {
            return;
        }

        try {
            $session = app(PaymentConnectors::class)->forStore($this->campaign->store)->retrieveCheckout($sessionId);
            ConfirmPayment::run($payment, $session, 'return');
            $this->order->refresh();
        } catch (Throwable $exception) {
            // The webhook will still confirm it; the page keeps checking.
            report($exception);
        }
    }

    public function render(): View
    {
        $this->order->loadMissing(['items.design', 'items.size', 'items.flavour', 'student']);

        return view('livewire.storefront.confirmation-page', [
            'store' => $this->campaign->store,
            'isPaid' => in_array($this->order->status, OrderStatus::counted(), true),
        ])->title(__('Order :number', ['number' => $this->order->number]).' · '.$this->campaign->school->name);
    }
}
