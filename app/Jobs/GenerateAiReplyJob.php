<?php

namespace App\Jobs;

use App\Models\Chatbot;
use App\Models\Conversation;
use App\Models\Message;
use App\Services\AiService;
use App\Services\HandoffService;
use App\Services\OrderAssistant;
use App\Services\Replies\ReplyEngine;
use App\Services\Replies\Texts;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class GenerateAiReplyJob implements ShouldQueue
{
    use Queueable;

    // Retry nahi: warna customer ko do do jawab ja sakte hain
    public int $tries = 1;
    public int $timeout = 120;

    public function __construct(public int $messageId) {}

    public function handle(AiService $ai, ReplyEngine $engine, HandoffService $handoff, OrderAssistant $orders): void
    {
        // Queue mein login user nahi hota, isliye scopes hata kar business_id se khud mila rahe hain
        $message = Message::withoutGlobalScopes()->find($this->messageId);

        if (! $message || $message->sender_type !== 'customer') {
            return;
        }

        $conversation = Conversation::withoutGlobalScopes()
            ->where('business_id', $message->business_id)
            ->find($message->conversation_id);

        if (! $conversation || $conversation->status !== 'ai') {
            return;
        }

        $bot = Chatbot::withoutGlobalScopes()
            ->where('business_id', $conversation->business_id)
            ->find($conversation->chatbot_id);

        if (! $bot || ! $bot->is_enabled) {
            return;
        }

        $serviceFailed = false;

        // Order wala sawal ho to jawab store se aata hai
        $result = $orders->handle($conversation, $bot, $message->body);

        if (! $result) {
            $chunks = [];

            try {
                $chunks = $ai->search($conversation->business_id, $message->body, 5);

                $minScore = (float) config('services.ai.min_score', 0);
                $chunks = array_values(array_filter($chunks, fn ($c) => $c['score'] >= $minScore));
            } catch (Throwable $e) {
                report($e);
                $serviceFailed = true;
            }

            // Search band ho tab bhi rules (greeting, agent, order) kaam karte hain
            $result = $engine->reply($message->body, $chunks, $bot);
        }

        // Jawab banne ke dauran customer ne human maang liya ho to AI beech mein na bole
        $conversation->refresh();
        if ($conversation->status !== 'ai') {
            return;
        }

        Message::create([
            'business_id'     => $conversation->business_id,
            'conversation_id' => $conversation->id,
            'sender_type'     => 'ai',
            'body'            => $result?->text ?? $this->fallback($bot, $serviceFailed),
        ]);

        if ($result?->handoff) {
            // Agent online ho to queue, warna ticket
            $handoff->request($conversation);

            return;
        }

        $conversation->update(['last_message_at' => now()]);
    }

    private function fallback(Chatbot $bot, bool $serviceFailed): string
    {
        $text = Texts::get($serviceFailed ? 'fallback_failed' : 'fallback_unknown');

        return $text . Texts::get($bot->human_handoff_enabled ? 'ask_human' : 'rephrase');
    }
}