<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NewTicketStaffMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $businessName,
        public string $ticketNumber,
        public string $ticketSubject,
        public string $customerName,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Naya ticket ' . $this->ticketNumber . ' (' . $this->businessName . ')');
    }

    public function content(): Content
    {
        $html = '<p>Naya support ticket aaya hai.</p>'
            . '<ul>'
            . '<li>Ticket: <strong>' . e($this->ticketNumber) . '</strong></li>'
            . '<li>Customer: ' . e($this->customerName) . '</li>'
            . '<li>Mauzu: ' . e($this->ticketSubject) . '</li>'
            . '</ul>'
            . '<p>Dashboard mein ja kar isay dekhein.</p>';

        return new Content(htmlString: $html);
    }
}