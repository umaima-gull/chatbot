<?php

namespace Tests\Feature;

use App\Events\MessageCreated;
use App\Models\Business;
use App\Models\Chatbot;
use App\Models\Conversation;
use App\Models\Message;
use App\Services\Replies\ReplyEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use Spatie\Permission\Models\Role;

class RuleReplyTest extends TestCase
{
    use RefreshDatabase;

    // protected function setUp(): void
    // {
    //     parent::setUp();

    //     Event::fake([MessageCreated::class]);
    //     config(['services.ai.key' => 'test-key', 'services.ai.url' => 'http://ai.test']);
    // }
    protected function setUp(): void
{
    parent::setUp();

    Event::fake([MessageCreated::class]);
    config(['services.ai.key' => 'test-key', 'services.ai.url' => 'http://ai.test']);

    foreach (['owner', 'manager', 'agent'] as $role) {
        Role::findOrCreate($role, 'web');
    }
}


    private function makeBot(bool $handoff = true): Chatbot
    {
        $b = Business::create(['name' => 'alpha', 'slug' => 'alpha']);

        return Chatbot::create([
            'business_id'           => $b->id,
            'name'                  => 'Bot',
            'human_handoff_enabled' => $handoff,
        ]);
    }

    private function chat(Chatbot $bot, string $body): array
    {
        $r = $this->postJson('/api/widget/start', ['public_key' => $bot->public_key])->assertCreated();
        $id = $r->json('conversation_id');

        $this->postJson('/api/widget/messages', [
            'conversation_id' => $id,
            'session_token'   => $r->json('session_token'),
            'body'            => $body,
        ])->assertCreated();

        $reply = Message::withoutGlobalScopes()
            ->where('conversation_id', $id)->where('sender_type', 'ai')->latest('id')->value('body');

        return [$id, (string) $reply];
    }

    public function test_greeting_works_even_if_ai_service_is_down(): void
    {
        Http::fake(['*/search' => Http::response([], 500)]);

        [, $reply] = $this->chat($this->makeBot(), 'Hello');

        $this->assertStringContainsString('How can I help', $reply);
        $this->assertStringNotContainsString('trouble', $reply);
    }

    public function test_common_greetings_get_a_greeting(): void
    {
        Http::fake(['*/search' => Http::response(['results' => []])]);

        $bot = $this->makeBot();

        foreach (['hello', 'Hi there', 'hey', 'Good morning', 'Assalamualaikum', 'aslam o alaikum'] as $greeting) {
            [, $reply] = $this->chat($bot, $greeting);

            $this->assertStringContainsString('How can I help', $reply, "Greeting not recognised: {$greeting}");
        }
    }

    public function test_thanks_gets_a_polite_reply(): void
    {
        Http::fake(['*/search' => Http::response(['results' => []])]);

        [, $reply] = $this->chat($this->makeBot(), 'ok thanks');

        $this->assertStringContainsString('welcome', $reply);
    }

    public function test_human_request_moves_chat_to_queue(): void
    {
        Http::fake(['*/search' => Http::response(['results' => []])]);

        [$id, $reply] = $this->chat($this->makeBot(), 'I want to talk to a human agent');

        $this->assertStringContainsString('human agent', $reply);
        $this->assertSame('waiting_human', Conversation::withoutGlobalScopes()->find($id)->status);
    }

    public function test_human_request_when_handoff_disabled_stays_with_ai(): void
    {
        Http::fake(['*/search' => Http::response(['results' => []])]);

        [$id] = $this->chat($this->makeBot(false), 'I want to talk to a human agent');

        $this->assertSame('ai', Conversation::withoutGlobalScopes()->find($id)->status);
    }

    public function test_order_status_question_asks_for_order_number(): void
    {
        Http::fake(['*/search' => Http::response(['results' => []])]);

        [$id, $reply] = $this->chat($this->makeBot(), 'Where is my order?');

        $this->assertStringContainsString('order number', $reply);
        $this->assertSame('ai', Conversation::withoutGlobalScopes()->find($id)->status);
    }

    public function test_picks_most_relevant_sentence(): void
    {
        $chunks = [[
            'chunk_id' => 1, 'document_id' => 1, 'score' => 0.88,
            'text' => "Returns are accepted within 7 days of delivery.\n\nDelivery to Lahore takes 2 days.",
        ]];

        $r = app(ReplyEngine::class)->reply(
            'How many days do I have to return an item?',
            $chunks,
            new Chatbot(['human_handoff_enabled' => true])
        );

        $this->assertStringContainsString('Returns are accepted', $r->text);
        $this->assertStringNotContainsString('Lahore', $r->text);
    }

    public function test_matches_word_forms_like_takes_and_take(): void
    {
        $chunks = [[
            'chunk_id' => 1, 'document_id' => 1, 'score' => 0.88,
            'text' => "Delivery takes 2 to 3 days in Lahore and Karachi.\n\nRefunds are issued within 5 days.",
        ]];

        $r = app(ReplyEngine::class)->reply('How long does delivery take?', $chunks, new Chatbot(['human_handoff_enabled' => true]));

        $this->assertStringContainsString('Delivery takes 2 to 3 days', $r->text);
        $this->assertStringNotContainsString('Refunds', $r->text);
    }

    public function test_unrelated_question_with_weak_match_gets_no_answer(): void
    {
        $chunks = [['chunk_id' => 1, 'document_id' => 1, 'score' => 0.77, 'text' => 'Returns are accepted within 7 days of delivery.']];

        $r = app(ReplyEngine::class)->reply('What is the weather like today?', $chunks, new Chatbot());

        $this->assertNull($r);
    }

    public function test_strong_score_without_shared_words_still_answers(): void
    {
        $chunks = [['chunk_id' => 1, 'document_id' => 1, 'score' => 0.9, 'text' => 'Refunds are issued within 5 days.']];

        $r = app(ReplyEngine::class)->reply('When will I get my money back?', $chunks, new Chatbot());

        $this->assertStringContainsString('Refunds', $r->text);
    }
}