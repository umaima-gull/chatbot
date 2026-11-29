<?php

namespace Tests\Feature;

use App\Events\MessageCreated;
use App\Models\Business;
use App\Models\Chatbot;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake([MessageCreated::class]);

        foreach (['super_admin', 'owner', 'manager', 'agent'] as $r) {
            Role::create(['name' => $r, 'guard_name' => 'web']);
        }
    }

    private function business(string $name, array $extra = []): Business
    {
        return Business::create(array_merge(['name' => $name, 'slug' => $name], $extra));
    }

    private function user(?Business $b, string $role, string $tag): User
    {
        $u = User::create([
            'business_id' => $b?->id,
            'name'        => $tag,
            'email'       => $tag . '@t.com',
            'password'    => 'password123',
        ]);
        $u->assignRole($role);

        return $u;
    }

    public function test_super_admin_lists_businesses(): void
    {
        $this->business('alpha');
        $this->business('beta');

        Sanctum::actingAs($this->user(null, 'super_admin', 'root'));

        $res = $this->getJson('/api/admin/businesses')->assertOk();

        $this->assertCount(2, $res->json('data'));
    }

    public function test_owner_cannot_use_admin_routes(): void
    {
        $owner = $this->user($this->business('alpha'), 'owner', 'ownera');
        Sanctum::actingAs($owner);

        $this->getJson('/api/admin/businesses')->assertForbidden();
        $this->getJson('/api/admin/sales-requests')->assertForbidden();
    }

    public function test_extend_trial_adds_days(): void
    {
        $b = $this->business('alpha', ['trial_ends_at' => now()->addDays(2)]);

        Sanctum::actingAs($this->user(null, 'super_admin', 'root'));

        $this->postJson("/api/admin/businesses/{$b->id}/extend-trial", ['days' => 10])->assertOk();

        $this->assertTrue($b->fresh()->trial_ends_at->isSameDay(now()->addDays(12)));
    }

    public function test_cannot_extend_trial_of_suspended_business(): void
    {
        $b = $this->business('alpha', ['status' => 'suspended']);

        Sanctum::actingAs($this->user(null, 'super_admin', 'root'));

        $this->postJson("/api/admin/businesses/{$b->id}/extend-trial", ['days' => 10])
            ->assertStatus(422);
    }

    public function test_expired_business_staff_blocked_but_me_works(): void
    {
        $b = $this->business('alpha', ['status' => 'expired']);

        Sanctum::actingAs($this->user($b, 'owner', 'ownera'));

        $this->getJson('/api/team')->assertStatus(402);
        $this->getJson('/api/me')->assertOk();
    }

    public function test_team_limit_from_plan_is_enforced(): void
    {
        $tiny  = Plan::create(['name' => 'Tiny', 'slug' => 'tiny', 'max_team_members' => 1]);
        $roomy = Plan::create(['name' => 'Roomy', 'slug' => 'roomy', 'max_team_members' => 5]);

        $ownerA = $this->user($this->business('alpha', ['plan_id' => $tiny->id]), 'owner', 'ownera');
        $ownerB = $this->user($this->business('beta', ['plan_id' => $roomy->id]), 'owner', 'ownerb');

        Sanctum::actingAs($ownerA);
        $this->postJson('/api/team/invite', ['email' => 'x@a.com', 'role' => 'agent'])->assertStatus(422);

        Sanctum::actingAs($ownerB);
        $this->postJson('/api/team/invite', ['email' => 'y@b.com', 'role' => 'agent'])->assertCreated();
    }

    public function test_widget_refuses_expired_business(): void
    {
        $b = $this->business('alpha', ['status' => 'expired']);
        $bot = Chatbot::create(['business_id' => $b->id, 'name' => 'Bot']);

        $this->postJson('/api/widget/start', ['public_key' => $bot->public_key])->assertForbidden();
    }

    public function test_contact_sales_flow(): void
    {
        $this->postJson('/api/contact-sales', [
            'name'    => 'Ali',
            'email'   => 'ali@x.com',
            'message' => 'Pricing chahiye',
        ])->assertCreated();

        $owner = $this->user($this->business('alpha'), 'owner', 'ownera');
        Sanctum::actingAs($owner);
        $this->getJson('/api/admin/sales-requests')->assertForbidden();

        Sanctum::actingAs($this->user(null, 'super_admin', 'root'));

        $res = $this->getJson('/api/admin/sales-requests')->assertOk();
        $this->assertCount(1, $res->json('data'));

        $id = $res->json('data.0.id');
        $this->patchJson("/api/admin/sales-requests/{$id}", ['status' => 'contacted'])
            ->assertOk()->assertJson(['status' => 'contacted']);
    }

    public function test_public_plans_show_only_active(): void
    {
        Plan::create(['name' => 'Live', 'slug' => 'live', 'is_active' => true]);
        Plan::create(['name' => 'Old', 'slug' => 'old', 'is_active' => false]);

        $this->getJson('/api/plans')->assertOk()->assertJsonCount(1);
    }
}