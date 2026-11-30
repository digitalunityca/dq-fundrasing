<?php

namespace App\Mail;

use App\Actions\Campaigns\BuildQrArchive;
use App\Models\Campaign;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Sends the school its QR archive. Queued: the archive is built in the
 * worker when the mail goes out, so the Manager never waits on it.
 */
class QrArchiveMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Campaign $campaign) {}

    public function envelope(): Envelope
    {
        $store = $this->campaign->store;

        return new Envelope(
            replyTo: filled($store?->contact_email) ? [new Address($store->contact_email, $store->name)] : [],
            subject: __('QR cards for the :campaign campaign', ['campaign' => $this->campaign->name]),
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.qr-archive',
            with: [
                'school' => $this->campaign->school,
                'store' => $this->campaign->store,
                'codeCount' => $this->campaign->students()->count(),
            ],
        );
    }

    /** @return array<int, Attachment> */
    public function attachments(): array
    {
        $path = BuildQrArchive::run($this->campaign);
        $contents = file_get_contents($path);
        unlink($path);

        return [
            Attachment::fromData(fn (): string => $contents, BuildQrArchive::fileName($this->campaign))->withMime('application/zip'),
        ];
    }
}
