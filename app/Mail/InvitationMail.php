<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class InvitationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $businessName,
        public string $role,
        public string $inviteUrl,
        public string $expiresOn,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->businessName . ' ki team mein shamil hone ki dawat');
    }

    public function content(): Content
    {
        $html = '<p>Assalam o Alaikum,</p>'
            . '<p><strong>' . e($this->businessName) . '</strong> ne aap ko <strong>' . e($this->role)
            . '</strong> ke taur par apni support team mein shamil hone ki dawat di hai.</p>'
            . '<p><a href="' . e($this->inviteUrl) . '">Account banane ke liye yahan click karein</a></p>'
            . '<p>Ye link ' . e($this->expiresOn) . ' tak chalega. Agar aap ko is ki umeed nahi thi to is email ko nazar andaz kar dein.</p>';

        return new Content(htmlString: $html);
    }
}