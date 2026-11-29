<?php

namespace Tests\Feature;

use App\Events\MessageCreated;
use App\Models\Business;
use App\Models\Chatbot;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;


use Illuminate\Support\Facades\Http;

class ChatTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake([MessageCreated::class]);
Http::fake();
        foreach (['owner', 'manager', 'agent'] as $r) {
            Role::create(['name' => $r, 'guard_name' => 'web']);
        }
    }

    private function makeUser(Business $b, string $role, string $tag): User
    {
        $u = User::create([
            'business_id' => $b->id,
            'name'        => $tag,
            'email'       => $tag . '@t.com',
            'password'    => 'password123',
        ]);
        $u->assignRole($role);

        return $u;
    }

    private function makeBusiness(string $name): array
    {
        $b = Business::create(['name' => $name, 'slug' => $name]);
        $bot = Chatbot::create([
            'business_id'     => $b->id,
            'name'            => 'Bot',
            'welcome_message' => 'Salam!',
        ]);

        return [$b, $bot];
    }

    private function startChat(Chatbot $bot): array
    {
        $r = $this->postJson('/api/widget/start', ['public_key' => $bot->public_key])->assertCreated();

        return [$r->json('conversation_id'), $r->json('session_token')];
    }

    public function test_widget_start_creates_conversation_with_welcome(): void
    {
        [$b, $bot] = $this->makeBusiness('alpha');

        [$id] = $this->startChat($bot);

        $conv = Conversation::withoutGlobalScopes()->find($id);
        $this->assertSame($b->id, $conv->business_id);
        $this->assertSame(1, $conv->messages()->withoutGlobalScopes()->count());
        Event::assertDispatched(MessageCreated::class);
    }

    public function test_wrong_or_disabled_chatbot_key_fails(): void
    {
        [, $bot] = $this->makeBusiness('alpha');

        $this->postJson('/api/widget/start', ['public_key' => 'cb_wrong'])->assertNotFound();

        $bot->update(['is_enabled' => false]);
        $this->postJson('/api/widget/start', ['public_key' => $bot->public_key])->assertNotFound();
    }

    public function test_customer_can_send_with_valid_token_only(): void
    {
        [, $bot] = $this->makeBusiness('alpha');
        [$id, $token] = $this->startChat($bot);

        $this->postJson('/api/widget/messages', [
            'conversation_id' => $id, 'session_token' => $token, 'body' => 'Mera order kahan hai?',
        ])->assertCreated();

        $this->postJson('/api/widget/messages', [
            'conversation_id' => $id, 'session_token' => 'galat-token', 'body' => 'hack',
        ])->assertForbidden();
    }

    public function test_token_of_one_chat_cannot_read_another_chat(): void
    {
        [, $botA] = $this->makeBusiness('alpha');
        [, $botB] = $this->makeBusiness('beta');

        [, $tokenA] = $this->startChat($botA);
        [$idB] = $this->startChat($botB);

        $this->getJson("/api/widget/messages?conversation_id={$idB}&session_token={$tokenA}")
            ->assertForbidden();
    }

    public function test_staff_sees_only_own_business_conversations(): void
    {
        [$bA, $botA] = $this->makeBusiness('alpha');
        [, $botB] = $this->makeBusiness('beta');

        $this->startChat($botA);
        $this->startChat($botB);

        Sanctum::actingAs($this->makeUser($bA, 'owner', 'ownera'));

        $this->getJson('/api/conversations')->assertOk()->assertJsonCount(1);
    }

    public function test_agent_reply_reaches_customer(): void
    {
        [$b, $bot] = $this->makeBusiness('alpha');
        [$id, $token] = $this->startChat($bot);

        $this->postJson('/api/widget/human', [
            'conversation_id' => $id, 'session_token' => $token,
        ])->assertOk()->assertJson(['status' => 'waiting_human']);

        $agent = $this->makeUser($b, 'agent', 'agent1');
        Sanctum::actingAs($agent);

        $this->postJson("/api/conversations/{$id}/reply", ['body' => 'Main madad karta hoon'])
            ->assertCreated();

        $conv = Conversation::withoutGlobalScopes()->find($id);
        $this->assertSame('human', $conv->status);
        $this->assertSame($agent->id, $conv->assigned_user_id);

        $this->app['auth']->forgetGuards();

        $res = $this->getJson("/api/widget/messages?conversation_id={$id}&session_token={$token}")
            ->assertOk();

        $this->assertContains('agent', array_column($res->json('messages'), 'sender_type'));
    }

    public function test_agent_cannot_reply_to_other_agents_chat(): void
    {
        [$b, $bot] = $this->makeBusiness('alpha');
        [$id] = $this->startChat($bot);

        $agent1 = $this->makeUser($b, 'agent', 'agent1');
        $agent2 = $this->makeUser($b, 'agent', 'agent2');

        Conversation::withoutGlobalScopes()->find($id)
            ->update(['assigned_user_id' => $agent1->id, 'status' => 'human']);

        Sanctum::actingAs($agent2);

        $this->postJson("/api/conversations/{$id}/reply", ['body' => 'meri chat nahi'])
            ->assertForbidden();
    }

    public function test_owner_cannot_assign_to_other_business_user(): void
    {
        [$bA, $botA] = $this->makeBusiness('alpha');
        [$bB] = $this->makeBusiness('beta');
        [$id] = $this->startChat($botA);

        $agentB = $this->makeUser($bB, 'agent', 'agentb');

        Sanctum::actingAs($this->makeUser($bA, 'owner', 'ownera'));

        $this->postJson("/api/conversations/{$id}/assign", ['user_id' => $agentB->id])
            ->assertNotFound();
    }
}