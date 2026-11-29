<?php

namespace Tests\Feature;

use App\Events\MessageCreated;
use App\Models\Business;
use App\Models\Chatbot;
use App\Models\Conversation;
use App\Models\Customer;
use App\Models\Message;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AnalyticsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake([MessageCreated::class]);
        config(['services.ai.key' => 'test-key', 'services.ai.url' => 'http://ai.test']);

        foreach (['owner', 'manager', 'agent'] as $r) {
            Role::create(['name' => $r, 'guard_name' => 'web']);
        }
    }

    private function business(string $name, ?Plan $plan = null): Business
    {
        return Business::create(['name' => $name, 'slug' => $name, 'plan_id' => $plan?->id]);
    }

    private function user(Business $b, string $role, string $tag): User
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

    private function conversation(Business $b, array $attrs = []): Conversation
    {
        $bot = Chatbot::withoutGlobalScopes()->firstOrCreate(
            ['business_id' => $b->id],
            ['name' => 'Bot']
        );

        $customer = Customer::withoutGlobalScopes()->create([
            'business_id' => $b->id,
            'name'        => 'Visitor',
        ]);

        return Conversation::create(array_merge([
            'business_id'        => $b->id,
            'chatbot_id'         => $bot->id,
            'customer_id'        => $customer->id,
            'channel'            => 'web',
            'status'             => 'ai',
            'session_token_hash' => hash('sha256', Str::random(20)),
            'last_message_at'    => now(),
        ], $attrs));
    }

    public function test_owner_sees_only_own_business_numbers(): void
    {
        $a = $this->business('alpha');
        $b = $this->business('beta');

        $this->conversation($a);
        $this->conversation($b);
        $this->conversation($b);

        Sanctum::actingAs($this->user($a, 'owner', 'ownera'));

        $this->getJson('/api/analytics/overview')
            ->assertOk()
            ->assertJsonPath('conversations.total', 1);
    }

    public function test_ai_and_human_split(): void
    {
        $b = $this->business('alpha');
        $agent = $this->user($b, 'agent', 'agent1');

        $this->conversation($b);
        $this->conversation($b);
        $this->conversation($b, ['status' => 'human', 'assigned_user_id' => $agent->id]);

        Sanctum::actingAs($this->user($b, 'owner', 'ownera'));

        $this->getJson('/api/analytics/overview')
            ->assertOk()
            ->assertJsonPath('conversations.total', 3)
            ->assertJsonPath('conversations.handled_by_ai', 2)
            ->assertJsonPath('conversations.handled_by_humans', 1)
            ->assertJsonPath('conversations.ai_share_percent', 66.7);
    }

    public function test_period_filter_excludes_old_conversations(): void
    {
        $b = $this->business('alpha');

        $this->conversation($b);
        $old = $this->conversation($b);
        $old->forceFill(['created_at' => now()->subDays(60)])->save();

        Sanctum::actingAs($this->user($b, 'owner', 'ownera'));

        $this->getJson('/api/analytics/overview?days=30')->assertJsonPath('conversations.total', 1);
        $this->getJson('/api/analytics/overview?days=90')->assertJsonPath('conversations.total', 2);
    }

    public function test_agent_cannot_view_analytics_or_usage(): void
    {
        $b = $this->business('alpha');

        Sanctum::actingAs($this->user($b, 'agent', 'agent1'));

        $this->getJson('/api/analytics/overview')->assertForbidden();
        $this->getJson('/api/usage')->assertForbidden();
    }

    public function test_agent_performance_numbers(): void
    {
        $b = $this->business('alpha');
        $agent = $this->user($b, 'agent', 'agent1');
        $owner = $this->user($b, 'owner', 'ownera');

        $conv = $this->conversation($b, ['status' => 'human', 'assigned_user_id' => $agent->id]);

        Message::create([
            'business_id'     => $b->id,
            'conversation_id' => $conv->id,
            'sender_type'     => 'agent',
            'sender_id'       => $agent->id,
            'body'            => 'Madad ke liye hazir hoon',
        ]);

        Sanctum::actingAs($owner);

        $res = $this->getJson('/api/analytics/agents')->assertOk();

        $this->assertCount(1, $res->json());
        $this->assertSame($agent->id, $res->json('0.id'));
        $this->assertSame(1, $res->json('0.conversations'));
        $this->assertSame(1, $res->json('0.replies'));
        $this->assertSame(0, $res->json('0.tickets_resolved'));
    }

    public function test_usage_shows_plan_limits(): void
    {
        $plan = Plan::create([
            'name' => 'Tiny', 'slug' => 'tiny',
            'max_team_members' => 3, 'max_knowledge_sources' => 7, 'max_monthly_conversations' => 50,
        ]);
        $b = $this->business('alpha', $plan);
        $this->conversation($b);

        Sanctum::actingAs($this->user($b, 'owner', 'ownera'));

        $this->getJson('/api/usage')
            ->assertOk()
            ->assertJsonPath('plan.name', 'Tiny')
            ->assertJsonPath('conversations_this_month.used', 1)
            ->assertJsonPath('conversations_this_month.limit', 50)
            ->assertJsonPath('knowledge_sources.limit', 7)
            ->assertJsonPath('team_members.used', 1);
    }

    public function test_knowledge_source_limit_is_enforced(): void
    {
        Http::fake(['*/ingest' => Http::response(['ingested' => 1])]);

        $plan = Plan::create(['name' => 'One', 'slug' => 'one', 'max_knowledge_sources' => 1]);
        $b = $this->business('alpha', $plan);

        Sanctum::actingAs($this->user($b, 'owner', 'ownera'));

        $this->postJson('/api/knowledge/manual', ['title' => 'a', 'content' => 'abc'])->assertCreated();
        $this->postJson('/api/knowledge/manual', ['title' => 'b', 'content' => 'def'])->assertStatus(422);
    }

    public function test_monthly_conversation_limit_blocks_new_chats(): void
    {
        $plan = Plan::create(['name' => 'One', 'slug' => 'one', 'max_monthly_conversations' => 1]);
        $b = $this->business('alpha', $plan);
        $bot = Chatbot::create(['business_id' => $b->id, 'name' => 'Bot']);

        $this->postJson('/api/widget/start', ['public_key' => $bot->public_key])->assertCreated();
        $this->postJson('/api/widget/start', ['public_key' => $bot->public_key])->assertForbidden();
    }

    public function test_no_plan_means_no_limit(): void
    {
        $b = $this->business('alpha');
        $bot = Chatbot::create(['business_id' => $b->id, 'name' => 'Bot']);

        for ($i = 0; $i < 3; $i++) {
            $this->postJson('/api/widget/start', ['public_key' => $bot->public_key])->assertCreated();
        }
    }
}