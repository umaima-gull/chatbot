<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TicketReplyMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $customerName,
        public string $ticketNumber,
        public string $replyBody,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Aap ke ticket ' . $this->ticketNumber . ' par jawab aaya hai');
    }

    public function content(): Content
    {
        $html = '<p>Assalam o Alaikum ' . e($this->customerName) . ',</p>'
            . '<p>Aap ke ticket <strong>' . e($this->ticketNumber) . '</strong> par hamari team ka jawab:</p>'
            . '<blockquote>' . nl2br(e($this->replyBody)) . '</blockquote>';

        return new Content(htmlString: $html);
    }
}