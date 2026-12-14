<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Tells the store a new order was paid. Sent in French to the store's contact email. */
class NewOrderNotice extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('New order :number · :organization', ['number' => $this->order->number, 'organization' => $this->order->campaign->organization->name]),
        );
    }

    public function content(): Content
    {
        $this->order->loadMissing(['customer', 'items.design', 'items.size', 'items.flavour', 'taxes', 'participant', 'campaign.organization']);

        return new Content(
            markdown: 'mail.new-order-notice',
            with: ['campaign' => $this->order->campaign],
        );
    }
}
