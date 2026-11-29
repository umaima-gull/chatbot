<?php

namespace Tests\Feature;

use App\Events\MessageCreated;
use App\Models\Business;
use App\Models\Chatbot;
use App\Models\Message;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AiReplyTest extends TestCase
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
    private function makeBot(string $name = 'alpha', bool $handoff = true): array
    {
        $b = Business::create(['name' => $name, 'slug' => $name]);
        $bot = Chatbot::create([
            'business_id'           => $b->id,
            'name'                  => 'Bot',
            'human_handoff_enabled' => $handoff,
        ]);

        return [$b, $bot];
    }

    private function startChat(Chatbot $bot): array
    {
        $r = $this->postJson('/api/widget/start', ['public_key' => $bot->public_key])->assertCreated();

        return [$r->json('conversation_id'), $r->json('session_token')];
    }

    private function say(int $id, string $token, string $body, array $extra = []): void
    {
        $this->postJson('/api/widget/messages', array_merge([
            'conversation_id' => $id,
            'session_token'   => $token,
            'body'            => $body,
        ], $extra))->assertCreated();
    }

    private function aiMessages(int $conversationId): array
    {
        return Message::withoutGlobalScopes()
            ->where('conversation_id', $conversationId)
            ->where('sender_type', 'ai')
            ->pluck('body')
            ->all();
    }

    private function fakeSearch(array $results): void
    {
        Http::fake(['*/search' => Http::response(['results' => $results])]);
    }

    public function test_ai_answers_from_knowledge(): void
    {
        $this->fakeSearch([
            ['chunk_id' => 1, 'document_id' => 1, 'score' => 0.9, 'text' => 'Return 7 din ke andar ho sakta hai.'],
        ]);

        [, $bot] = $this->makeBot();
        [$id, $token] = $this->startChat($bot);

        $this->say($id, $token, 'return kitne din mein hota hai?');

        $replies = $this->aiMessages($id);
        $this->assertCount(1, $replies);
        $this->assertStringContainsString('Return 7 din', $replies[0]);
    }

    public function test_no_results_offers_human_agent(): void
    {
        $this->fakeSearch([]);

        [, $bot] = $this->makeBot();
        [$id, $token] = $this->startChat($bot);

        $this->say($id, $token, 'aaj mausam kaisa hai?');

        $replies = $this->aiMessages($id);
        $this->assertCount(1, $replies);
        $this->assertStringContainsString('human agent', $replies[0]);
    }

    public function test_ai_service_down_gives_polite_fallback(): void
    {
        Http::fake(['*/search' => Http::response([], 500)]);

        [, $bot] = $this->makeBot();
        [$id, $token] = $this->startChat($bot);

        // Customer ka message save hona chahiye, chahe AI band ho
               $this->say($id, $token, 'delivery kitne din mein hogi?');

        $replies = $this->aiMessages($id);
        $this->assertCount(1, $replies);
                $this->assertStringContainsString('having trouble', $replies[0]);
    }

    public function test_ai_stays_silent_after_human_requested(): void
    {
        Http::fake();

        [, $bot] = $this->makeBot();
        [$id, $token] = $this->startChat($bot);

        $this->postJson('/api/widget/human', [
            'conversation_id' => $id,
            'session_token'   => $token,
        ])->assertOk();

        $this->say($id, $token, 'koi hai?');

        $this->assertCount(0, $this->aiMessages($id));
        Http::assertNothingSent();
    }

    public function test_search_uses_conversations_business_not_request_value(): void
    {
        $this->fakeSearch([]);

        [$b, $bot] = $this->makeBot();
        [$id, $token] = $this->startChat($bot);

        $this->say($id, $token, 'return?', ['business_id' => 999]); // chori ki koshish

        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/search')
            && $r['business_id'] === $b->id);
    }

    public function test_weak_matches_below_min_score_are_ignored(): void
    {
        config(['services.ai.min_score' => 0.8]);
        $this->fakeSearch([
            ['chunk_id' => 1, 'document_id' => 1, 'score' => 0.5, 'text' => 'Delivery Lahore mein 2 din.'],
        ]);

        [, $bot] = $this->makeBot();
        [$id, $token] = $this->startChat($bot);

        $this->say($id, $token, 'mausam?');

        $replies = $this->aiMessages($id);
        $this->assertCount(1, $replies);
        $this->assertStringNotContainsString('Delivery', $replies[0]);
        $this->assertStringContainsString('human agent', $replies[0]);
    }

    public function test_no_human_offer_when_handoff_disabled(): void
    {
        $this->fakeSearch([]);

        [, $bot] = $this->makeBot('beta', false);
        [$id, $token] = $this->startChat($bot);

        $this->say($id, $token, 'kuch');

        $this->assertStringNotContainsString('human agent', $this->aiMessages($id)[0]);
    }
}