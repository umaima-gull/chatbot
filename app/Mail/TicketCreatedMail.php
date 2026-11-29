<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TicketCreatedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $customerName,
        public string $ticketNumber,
        public string $ticketSubject,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Aap ka ticket ' . $this->ticketNumber . ' ban gaya hai');
    }

    public function content(): Content
    {
        $html = '<p>Assalam o Alaikum ' . e($this->customerName) . ',</p>'
            . '<p>Aap ki request ke liye ticket <strong>' . e($this->ticketNumber) . '</strong> ban gaya hai.</p>'
            . '<p>Mauzu: ' . e($this->ticketSubject) . '</p>'
            . '<p>Hamari team jald aap se rabta karegi. Shukriya!</p>';

        return new Content(htmlString: $html);
    }
}