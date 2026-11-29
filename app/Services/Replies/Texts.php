<?php

namespace App\Services\Replies;

class Texts
{
    private const TEXT = [
        'greeting'         => 'Hello! How can I help you today?',
        'thanks'           => "You're welcome! Let me know if you need anything else.",
        'human_ok'         => "Sure, I'm connecting you with a human agent. Please wait a moment.",
        'human_off'        => "Sorry, talking to a human agent isn't available right now. Please ask your question and I'll try to help.",
        'order'            => "To look up your order I need your order number. For now I can't check order status myself.",
        'ask_human'        => ' Would you like to talk to a human agent?',
        'rephrase'         => ' Please try asking in different words.',
        'fallback_unknown' => "I couldn't find an answer to that in my information.",
        'fallback_failed'  => "Sorry, I'm having trouble answering right now.",
        'from_knowledge'   => 'According to our information: ',
        'handoff_queued'   => 'Your request for a human agent has been sent. Please wait a moment.',
        'handoff_ticket'   => 'No agent is available right now. We created ticket {number} for you and our team will get back to you soon.',
        'ticket_created'   => 'Ticket {number} has been created. Our team will contact you soon.',
    ];

    public static function get(string $key, array $vars = []): string
    {
        $text = self::TEXT[$key];

        foreach ($vars as $name => $value) {
            $text = str_replace('{' . $name . '}', (string) $value, $text);
        }

        return $text;
    }
}