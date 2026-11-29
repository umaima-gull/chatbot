<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TeamTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['super_admin', 'owner', 'manager', 'agent'] as $r) {
            Role::create(['name' => $r, 'guard_name' => 'web']);
        }
    }

    private function makeUser(string $biz, string $role): User
    {
        $business = Business::firstOrCreate(['slug' => $biz], ['name' => $biz]);

        $user = User::create([
            'business_id' => $business->id,
            'name'        => $role . ' ' . $biz,
            'email'       => $role . '@' . $biz . '.com',
            'password'    => 'password123',
        ]);
        $user->assignRole($role);

        return $user;
    }

    public function test_owner_can_invite_and_invitee_can_accept(): void
    {
        $owner = $this->makeUser('alpha', 'owner');
        Sanctum::actingAs($owner);

        $res = $this->postJson('/api/team/invite', [
            'email' => 'newagent@alpha.com',
            'role'  => 'agent',
        ])->assertCreated();

        $token = $res->json('token');

        $this->app['auth']->forgetGuards();

        $this->postJson('/api/invitations/accept', [
            'token'                 => $token,
            'name'                  => 'New Agent',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ])->assertCreated();

        $agent = User::where('email', 'newagent@alpha.com')->first();
        $this->assertTrue($agent->hasRole('agent'));
        $this->assertSame($owner->business_id, $agent->business_id);
    }

    public function test_agent_cannot_invite(): void
    {
        $agent = $this->makeUser('alpha', 'agent');
        Sanctum::actingAs($agent);

        $this->postJson('/api/team/invite', [
            'email' => 'x@alpha.com',
            'role'  => 'agent',
        ])->assertForbidden();
    }

    public function test_manager_cannot_invite_manager(): void
    {
        $manager = $this->makeUser('alpha', 'manager');
        Sanctum::actingAs($manager);

        $this->postJson('/api/team/invite', [
            'email' => 'x@alpha.com',
            'role'  => 'manager',
        ])->assertForbidden();
    }

    public function test_team_list_shows_only_own_business(): void
    {
        $ownerA = $this->makeUser('alpha', 'owner');
        $this->makeUser('beta', 'owner');
        Sanctum::actingAs($ownerA);

        $res = $this->getJson('/api/team')->assertOk();

        $this->assertCount(1, $res->json());
    }

    public function test_cannot_deactivate_user_of_other_business(): void
    {
        $ownerA = $this->makeUser('alpha', 'owner');
        $agentB = $this->makeUser('beta', 'agent');
        Sanctum::actingAs($ownerA);

        $this->patchJson('/api/team/' . $agentB->id . '/toggle')->assertNotFound();
    }

    public function test_owner_can_deactivate_agent(): void
    {
        $owner = $this->makeUser('alpha', 'owner');
        $agent = $this->makeUser('alpha', 'agent');
        Sanctum::actingAs($owner);

        $this->patchJson('/api/team/' . $agent->id . '/toggle')
            ->assertOk()
            ->assertJson(['is_active' => false]);
    }
}