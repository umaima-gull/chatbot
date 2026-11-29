<?php

namespace Tests\Feature;

use App\Events\MessageCreated;
use App\Models\Business;
use App\Models\Chatbot;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TicketTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake([MessageCreated::class]);

        foreach (['owner', 'manager', 'agent'] as $r) {
            Role::create(['name' => $r, 'guard_name' => 'web']);
        }
    }

    private function makeBusiness(string $name): array
    {
        $b = Business::create(['name' => $name, 'slug' => $name]);
        $bot = Chatbot::create(['business_id' => $b->id, 'name' => 'Bot']);

        return [$b, $bot];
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

    private function ticketFromWidget(Chatbot $bot): int
    {
        $start = $this->postJson('/api/widget/start', ['public_key' => $bot->public_key])->assertCreated();

        $this->postJson('/api/widget/ticket', [
            'conversation_id' => $start->json('conversation_id'),
            'session_token'   => $start->json('session_token'),
            'subject'         => 'Order late hai',
        ])->assertCreated();

        return Ticket::withoutGlobalScopes()->latest('id')->value('id');
    }

    public function test_widget_creates_ticket_with_number(): void
    {
        [, $bot] = $this->makeBusiness('alpha');

        $id = $this->ticketFromWidget($bot);

        $this->assertStringStartsWith('TKT-', Ticket::withoutGlobalScopes()->find($id)->number);
    }

    public function test_widget_ticket_needs_valid_token(): void
    {
        [, $bot] = $this->makeBusiness('alpha');
        $start = $this->postJson('/api/widget/start', ['public_key' => $bot->public_key]);

        $this->postJson('/api/widget/ticket', [
            'conversation_id' => $start->json('conversation_id'),
            'session_token'   => 'galat',
            'subject'         => 'x',
        ])->assertForbidden();
    }

    public function test_staff_sees_only_own_business_tickets(): void
    {
        [$bA, $botA] = $this->makeBusiness('alpha');
        [, $botB] = $this->makeBusiness('beta');

        $this->ticketFromWidget($botA);
        $this->ticketFromWidget($botB);

        Sanctum::actingAs($this->makeUser($bA, 'owner', 'ownera'));

        $this->getJson('/api/tickets')->assertOk()->assertJsonCount(1);
    }

    public function test_agent_reply_moves_ticket_to_in_progress(): void
    {
        [$b, $bot] = $this->makeBusiness('alpha');
        $id = $this->ticketFromWidget($bot);

        $agent = $this->makeUser($b, 'agent', 'agent1');
        Sanctum::actingAs($agent);

        $this->postJson("/api/tickets/{$id}/reply", ['body' => 'Check kar raha hoon'])->assertCreated();

        $t = Ticket::withoutGlobalScopes()->find($id);
        $this->assertSame('in_progress', $t->status);
        $this->assertSame($agent->id, $t->assigned_user_id);
    }

    public function test_agent_cannot_touch_other_agents_ticket(): void
    {
        [$b, $bot] = $this->makeBusiness('alpha');
        $id = $this->ticketFromWidget($bot);

        $a1 = $this->makeUser($b, 'agent', 'agent1');
        $a2 = $this->makeUser($b, 'agent', 'agent2');

        Ticket::withoutGlobalScopes()->find($id)->update(['assigned_user_id' => $a1->id]);

        Sanctum::actingAs($a2);

        $this->postJson("/api/tickets/{$id}/reply", ['body' => 'meri nahi'])->assertForbidden();
    }

    public function test_status_update_validates_and_works(): void
    {
        [$b, $bot] = $this->makeBusiness('alpha');
        $id = $this->ticketFromWidget($bot);

        Sanctum::actingAs($this->makeUser($b, 'owner', 'ownera'));

        $this->patchJson("/api/tickets/{$id}/status", ['status' => 'banana'])->assertStatus(422);
        $this->patchJson("/api/tickets/{$id}/status", ['status' => 'resolved'])
            ->assertOk()->assertJson(['status' => 'resolved']);
    }

    public function test_cannot_open_other_business_ticket(): void
    {
        [, $botA] = $this->makeBusiness('alpha');
        [$bB] = $this->makeBusiness('beta');

        $id = $this->ticketFromWidget($botA);

        Sanctum::actingAs($this->makeUser($bB, 'owner', 'ownerb'));

        $this->getJson("/api/tickets/{$id}")->assertNotFound();
    }
}