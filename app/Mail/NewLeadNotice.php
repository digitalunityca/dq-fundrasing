<?php

namespace App\Mail;

use App\Filament\Resources\Leads\LeadResource;
use App\Models\Lead;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Tells the team a group asked to run a campaign. Sent in French; replying writes to the contact. */
class NewLeadNotice extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Lead $lead) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address($this->lead->email, $this->lead->contact_name)],
            subject: __('New campaign request · :organization', ['organization' => $this->lead->organization_name]),
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.new-lead-notice',
            with: ['url' => LeadResource::getUrl('view', ['record' => $this->lead], panel: 'admin')],
        );
    }
}
