<?php

namespace App\Mail;

use App\Actions\Storefront\StartCheckout;
use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** The buyer's confirmation once the order is paid, in the language they ordered in. */
class OrderConfirmation extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order) {}

    public function envelope(): Envelope
    {
        $store = $this->order->campaign->store;

        return new Envelope(
            replyTo: filled($store->contact_email) ? [new Address($store->contact_email, $store->name)] : [],
            subject: __('Your order :number is confirmed', ['number' => $this->order->number]),
        );
    }

    public function content(): Content
    {
        $this->order->loadMissing(['items.design', 'items.size', 'items.flavour', 'student', 'campaign.school', 'campaign.store']);

        return new Content(
            markdown: 'mail.order-confirmation',
            with: [
                'campaign' => $this->order->campaign,
                'store' => $this->order->campaign->store,
                'orderUrl' => StartCheckout::confirmationUrl($this->order),
            ],
        );
    }
}
