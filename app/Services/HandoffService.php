<?php

namespace App\Services;

use App\Mail\NewTicketStaffMail;
use App\Mail\TicketCreatedMail;
use App\Models\Business;
use App\Models\Conversation;
use App\Models\Customer;
use App\Models\Message;
use App\Models\Ticket;
use App\Models\User;
use App\Services\Replies\Texts;
use Illuminate\Support\Facades\Mail;

class HandoffService
{
    // Inme se koi online ho to chat queue mein jati hai, warna ticket banta hai
    public const SUPPORT_ROLES = ['agent', 'manager', 'owner'];

    /** Chat ko human queue mein daalta hai. Koi online na ho to ticket wapas karta hai. */
    public function request(Conversation $conversation): ?Ticket
    {
        $someoneOnline = User::where('business_id', $conversation->business_id)
            ->availableForChat()
            ->role(self::SUPPORT_ROLES)
            ->exists();

        $conversation->update(['status' => 'waiting_human', 'last_message_at' => now()]);

        if ($someoneOnline) {
            $this->system($conversation, Texts::get('handoff_queued'));

            return null;
        }

        $ticket = $this->openTicketFor($conversation);

        $this->system($conversation, Texts::get('handoff_ticket', ['number' => $ticket->number]));

        return $ticket;
    }

    public function notifyTicketCreated(Ticket $ticket): void
    {
        $customer = Customer::withoutGlobalScopes()
            ->where('business_id', $ticket->business_id)
            ->find($ticket->customer_id);

        if ($customer?->email) {
            Mail::to($customer->email)->queue(
                new TicketCreatedMail($customer->name, $ticket->number, $ticket->subject)
            );
        }

        $businessName = Business::find($ticket->business_id)?->name ?? '';

        User::where('business_id', $ticket->business_id)
            ->where('is_active', true)
            ->role(['owner', 'manager'])
            ->pluck('email')
            ->each(fn ($email) => Mail::to($email)->queue(
                new NewTicketStaffMail($businessName, $ticket->number, $ticket->subject, $customer?->name ?? 'Visitor')
            ));
    }

    private function openTicketFor(Conversation $conversation): Ticket
    {
        $existing = Ticket::withoutGlobalScopes()
            ->where('business_id', $conversation->business_id)
            ->where('conversation_id', $conversation->id)
            ->whereIn('status', ['open', 'pending', 'in_progress'])
            ->first();

        if ($existing) {
            return $existing;
        }

        $lastMessages = Message::withoutGlobalScopes()
            ->where('business_id', $conversation->business_id)
            ->where('conversation_id', $conversation->id)
            ->where('sender_type', 'customer')
            ->latest('id')
            ->limit(3)
            ->pluck('body')
            ->reverse()
            ->implode("\n");

        $ticket = Ticket::create([
            'business_id'     => $conversation->business_id,
            'customer_id'     => $conversation->customer_id,
            'conversation_id' => $conversation->id,
            'subject'         => 'Human support request (chat)',
            'description'     => $lastMessages !== '' ? $lastMessages : null,
        ]);

        $this->notifyTicketCreated($ticket);

        return $ticket;
    }

    private function system(Conversation $conversation, string $body): void
    {
        Message::create([
            'business_id'     => $conversation->business_id,
            'conversation_id' => $conversation->id,
            'sender_type'     => 'system',
            'body'            => $body,
        ]);
    }
}