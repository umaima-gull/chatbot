<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Chatbot;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ChatbotTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Role::create(['name' => 'owner', 'guard_name' => 'web']);
    }

    private function owner(string $biz): User
    {
        $b = Business::create(['name' => $biz, 'slug' => $biz]);
        $u = User::create([
            'business_id' => $b->id,
            'name' => $biz,
            'email' => $biz . '@t.com',
            'password' => 'password123',
        ]);
        $u->assignRole('owner');

        return $u;
    }

    public function test_owner_creates_chatbot_with_public_key(): void
    {
        Sanctum::actingAs($this->owner('alpha'));

        $res = $this->postJson('/api/chatbots', ['name' => 'Helper'])->assertCreated();

        $this->assertStringStartsWith('cb_', $res->json('public_key'));
    }

    public function test_cannot_update_other_business_chatbot(): void
    {
        $a = $this->owner('alpha');
        $b = $this->owner('beta');

        Sanctum::actingAs($b);
        $botId = $this->postJson('/api/chatbots', ['name' => 'Beta Bot'])->json('id');

        Sanctum::actingAs($a);
        $this->patchJson('/api/chatbots/' . $botId, ['name' => 'Hacked'])->assertNotFound();
    }

    public function test_store_credentials_are_encrypted_and_hidden(): void
    {
        $this->actingAs($this->owner('alpha'));

        $store = Store::create([
            'platform'    => 'shopify',
            'name'        => 'My Shop',
            'credentials' => ['token' => 'secret-token'],
        ]);

        $raw = \DB::table('stores')->where('id', $store->id)->value('credentials');

        $this->assertStringNotContainsString('secret-token', $raw);
        $this->assertArrayNotHasKey('credentials', $store->toArray());
    }
}