<?php

namespace Tests\Feature;

use App\Events\MessageCreated;
use App\Mail\InvitationMail;
use App\Mail\NewTicketStaffMail;
use App\Mail\TicketCreatedMail;
use App\Mail\TicketReplyMail;
use App\Models\Business;
use App\Models\Chatbot;
use App\Models\Conversation;
use App\Models\Customer;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake([MessageCreated::class]);
        Mail::fake();
        Http::fake(['*/search' => Http::response(['results' => []])]);
        config(['services.ai.key' => 'test-key', 'services.ai.url' => 'http://ai.test']);

        foreach (['owner', 'manager', 'agent'] as $r) {
            Role::create(['name' => $r, 'guard_name' => 'web']);
        }
    }

    private function business(string $name = 'alpha'): Business
    {
        return Business::create(['name' => $name, 'slug' => $name]);
    }

    private function user(Business $b, string $role, string $tag, array $extra = []): User
    {
        $u = User::create([
            'business_id' => $b->id,
            'name'        => $tag,
            'email'       => $tag . '@t.com',
            'password'    => 'password123',
        ]);
        $u->assignRole($role);

              if ($extra) {
            $u->forceFill($extra)->save();
        }

        return $u->fresh();
    }
    private function online(): array
    {
        return ['is_available' => true, 'last_seen_at' => now()];
    }

    private function bot(Business $b): Chatbot
    {
        return Chatbot::create(['business_id' => $b->id, 'name' => 'Bot']);
    }

    private function startChat(Chatbot $bot, ?string $email = null): array
    {
        $r = $this->postJson('/api/widget/start', array_filter([
            'public_key' => $bot->public_key,
            'email'      => $email,
        ]))->assertCreated();

        return [$r->json('conversation_id'), $r->json('session_token')];
    }

    private function requestHuman(int $id, string $token)
    {
        return $this->postJson('/api/widget/human', ['conversation_id' => $id, 'session_token' => $token]);
    }

    public function test_agent_can_go_online_and_offline(): void
    {
        $agent = $this->user($this->business(), 'agent', 'agent1');
        Sanctum::actingAs($agent);

        $this->postJson('/api/presence', ['available' => true])
            ->assertOk()->assertJson(['is_available' => true, 'online' => true]);

        $this->postJson('/api/presence', ['available' => false])
            ->assertOk()->assertJson(['online' => false]);
    }

    public function test_presence_expires_without_heartbeat(): void
    {
        $agent = $this->user($this->business(), 'agent', 'agent1', [
            'is_available' => true,
            'last_seen_at' => now()->subMinutes(10),
        ]);

        $this->assertFalse($agent->fresh()->online);

        Sanctum::actingAs($agent);

        $this->postJson('/api/presence/heartbeat')->assertOk()->assertJson(['online' => true]);
    }

    public function test_presence_requires_login(): void
    {
        $this->postJson('/api/presence', ['available' => true])->assertUnauthorized();
    }

    public function test_human_request_goes_to_queue_when_agent_online(): void
    {
        $b = $this->business();
        $bot = $this->bot($b);
        $this->user($b, 'agent', 'agent1', $this->online());

        [$id, $token] = $this->startChat($bot);

        $this->requestHuman($id, $token)
            ->assertOk()
            ->assertJson(['status' => 'waiting_human'])
            ->assertJsonMissingPath('ticket_number');

        $this->assertSame(0, Ticket::withoutGlobalScopes()->count());
    }

    public function test_human_request_creates_ticket_when_no_agent_online(): void
    {
        $b = $this->business();
        $bot = $this->bot($b);

        [$id, $token] = $this->startChat($bot);

        $res = $this->requestHuman($id, $token)
            ->assertOk()
            ->assertJson(['status' => 'waiting_human'])
            ->assertJsonStructure(['ticket_number']);

        $ticket = Ticket::withoutGlobalScopes()->first();
        $this->assertSame($res->json('ticket_number'), $ticket->number);
        $this->assertSame($id, $ticket->conversation_id);
    }

    public function test_stale_or_deactivated_agents_do_not_count_as_online(): void
    {
        $b = $this->business();
        $bot = $this->bot($b);

        $this->user($b, 'agent', 'stale', ['is_available' => true, 'last_seen_at' => now()->subMinutes(10)]);
        $this->user($b, 'agent', 'gone', ['is_available' => true, 'last_seen_at' => now(), 'is_active' => false]);

        [$id, $token] = $this->startChat($bot);

        $this->requestHuman($id, $token)->assertOk()->assertJsonStructure(['ticket_number']);
    }

    public function test_repeated_human_request_does_not_create_second_ticket(): void
    {
        $bot = $this->bot($this->business());
        [$id, $token] = $this->startChat($bot);

        $this->requestHuman($id, $token)->assertOk();
        $this->requestHuman($id, $token)->assertOk();

        $this->assertSame(1, Ticket::withoutGlobalScopes()->count());
    }

    public function test_rule_handoff_without_agent_creates_ticket(): void
    {
        $bot = $this->bot($this->business());
        [$id, $token] = $this->startChat($bot);

        $this->postJson('/api/widget/messages', [
            'conversation_id' => $id,
            'session_token'   => $token,
            'body'            => 'mujhe agent se baat karni hai',
        ])->assertCreated();

        $this->assertSame(1, Ticket::withoutGlobalScopes()->count());
        $this->assertSame('waiting_human', Conversation::withoutGlobalScopes()->find($id)->status);
    }

    public function test_customer_gets_email_for_manual_ticket(): void
    {
        $bot = $this->bot($this->business());
        [$id, $token] = $this->startChat($bot, 'cust@x.com');

        $this->postJson('/api/widget/ticket', [
            'conversation_id' => $id,
            'session_token'   => $token,
            'subject'         => 'Order late hai',
        ])->assertCreated();

        Mail::assertQueued(TicketCreatedMail::class, fn ($m) => $m->hasTo('cust@x.com'));
    }

    public function test_customer_gets_email_when_ticket_is_auto_created(): void
    {
        $bot = $this->bot($this->business());
        [$id, $token] = $this->startChat($bot, 'cust@x.com');

        $this->requestHuman($id, $token)->assertOk();

        Mail::assertQueued(TicketCreatedMail::class, fn ($m) => $m->hasTo('cust@x.com'));
    }

    public function test_new_ticket_emails_owner_and_manager_not_agent(): void
    {
        $b = $this->business();
        $bot = $this->bot($b);

        $this->user($b, 'owner', 'owner1');
        $this->user($b, 'manager', 'mgr1');
        $this->user($b, 'agent', 'agent1');

        [$id, $token] = $this->startChat($bot);

        $this->postJson('/api/widget/ticket', [
            'conversation_id' => $id,
            'session_token'   => $token,
            'subject'         => 'Order late hai',
        ])->assertCreated();

        Mail::assertQueued(NewTicketStaffMail::class, fn ($m) => $m->hasTo('owner1@t.com'));
        Mail::assertQueued(NewTicketStaffMail::class, fn ($m) => $m->hasTo('mgr1@t.com'));
        Mail::assertNotQueued(NewTicketStaffMail::class, fn ($m) => $m->hasTo('agent1@t.com'));
    }

    private function ticketFor(Business $b, ?string $customerEmail): Ticket
    {
        $customer = Customer::withoutGlobalScopes()->create([
            'business_id' => $b->id,
            'name'        => 'Sara',
            'email'       => $customerEmail,
        ]);

        return Ticket::withoutGlobalScopes()->create([
            'business_id' => $b->id,
            'customer_id' => $customer->id,
            'subject'     => 'Parcel late',
        ]);
    }

    public function test_ticket_reply_is_emailed_to_customer(): void
    {
        $b = $this->business();
        $agent = $this->user($b, 'agent', 'agent1');
        $ticket = $this->ticketFor($b, 'sara@cust.com');

        Sanctum::actingAs($agent);

        $this->postJson("/api/tickets/{$ticket->id}/reply", ['body' => 'Hum check kar rahe hain'])->assertCreated();

        Mail::assertQueued(TicketReplyMail::class, fn ($m) => $m->hasTo('sara@cust.com'));
    }

    public function test_no_reply_email_if_customer_has_no_email(): void
    {
        $b = $this->business();
        $agent = $this->user($b, 'agent', 'agent1');
        $ticket = $this->ticketFor($b, null);

        Sanctum::actingAs($agent);

        $this->postJson("/api/tickets/{$ticket->id}/reply", ['body' => 'Hum check kar rahe hain'])->assertCreated();

        Mail::assertNotQueued(TicketReplyMail::class);
    }

    public function test_invitation_is_emailed_and_token_hidden_outside_dev(): void
    {
        $owner = $this->user($this->business(), 'owner', 'owner1');
        Sanctum::actingAs($owner);

        $this->postJson('/api/team/invite', ['email' => 'new@alpha.com', 'role' => 'agent'])
            ->assertCreated()
            ->assertJsonStructure(['token']);

        Mail::assertQueued(InvitationMail::class, fn ($m) => $m->hasTo('new@alpha.com'));

        $this->app->detectEnvironment(fn () => 'production');

        $this->postJson('/api/team/invite', ['email' => 'new2@alpha.com', 'role' => 'agent'])
            ->assertCreated()
            ->assertJsonMissingPath('token');
    }
}