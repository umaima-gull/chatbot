<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Chatbot;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StoreTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['owner', 'manager', 'agent'] as $r) {
            Role::create(['name' => $r, 'guard_name' => 'web']);
        }
    }

    private function business(string $name): Business
    {
        return Business::create(['name' => $name, 'slug' => $name]);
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

    private function makeStore(Business $b, array $extra = []): Store
    {
        return Store::withoutGlobalScopes()->create(array_merge([
            'business_id' => $b->id,
            'platform'    => 'woocommerce',
            'name'        => 'Woo',
            'store_url'   => 'https://woo.example.com',
            'credentials' => ['consumer_key' => 'ck_1', 'consumer_secret' => 'cs_1'],
        ], $extra));
    }

    public function test_owner_creates_store_and_secrets_are_never_returned(): void
    {
        Sanctum::actingAs($this->user($this->business('alpha'), 'owner', 'ownera'));

        $res = $this->postJson('/api/stores', [
            'platform'    => 'shopify',
            'name'        => 'My Shop',
            'store_url'   => 'https://my-shop.myshopify.com/',
            'credentials' => ['access_token' => 'shpat_supersecret'],
        ])->assertCreated()
            ->assertJsonPath('status', 'pending')
            ->assertJsonPath('store_url', 'https://my-shop.myshopify.com')
            ->assertJsonPath('credentials_set.0', 'access_token');

        $this->assertStringNotContainsString('shpat_supersecret', $res->getContent());
        $this->assertStringNotContainsString('shpat_supersecret', (string) DB::table('stores')->value('credentials'));

        $list = $this->getJson('/api/stores')->assertOk();
        $this->assertStringNotContainsString('shpat_supersecret', $list->getContent());
    }

    public function test_only_owner_can_manage_stores(): void
    {
        $b = $this->business('alpha');

        foreach (['manager', 'agent'] as $role) {
            Sanctum::actingAs($this->user($b, $role, $role));

            $this->getJson('/api/stores')->assertForbidden();
            $this->postJson('/api/stores', ['platform' => 'custom', 'name' => 'x', 'store_url' => 'https://x.example.com'])
                ->assertForbidden();
        }
    }

    public function test_other_business_cannot_see_or_change_store(): void
    {
        $a = $this->business('alpha');
        $b = $this->business('beta');
        $store = $this->makeStore($a);

        Sanctum::actingAs($this->user($b, 'owner', 'ownerb'));

        $this->getJson('/api/stores')->assertOk()->assertJsonCount(0);
        $this->patchJson("/api/stores/{$store->id}", ['name' => 'Hacked'])->assertNotFound();
        $this->deleteJson("/api/stores/{$store->id}")->assertNotFound();
    }

    public function test_shopify_validation(): void
    {
        Sanctum::actingAs($this->user($this->business('alpha'), 'owner', 'ownera'));

        $base = ['platform' => 'shopify', 'name' => 'S', 'credentials' => ['access_token' => 't']];

        // token ke baghair
        $this->postJson('/api/stores', ['platform' => 'shopify', 'name' => 'S', 'store_url' => 'https://a.myshopify.com'])
            ->assertStatus(422);

        // myshopify.com ke baghair
        $this->postJson('/api/stores', $base + ['store_url' => 'https://shop.example.com'])->assertStatus(422);

        // https ke baghair
        $this->postJson('/api/stores', $base + ['store_url' => 'http://a.myshopify.com'])->assertStatus(422);
    }

    public function test_woocommerce_needs_key_and_secret(): void
    {
        Sanctum::actingAs($this->user($this->business('alpha'), 'owner', 'ownera'));

        $base = ['platform' => 'woocommerce', 'name' => 'W', 'store_url' => 'https://woo.example.com'];

        $this->postJson('/api/stores', $base + ['credentials' => ['consumer_key' => 'ck']])->assertStatus(422);
        $this->postJson('/api/stores', $base + ['credentials' => ['consumer_key' => 'ck', 'consumer_secret' => 'cs']])
            ->assertCreated();
    }

    public function test_private_and_local_urls_are_rejected(): void
    {
        Sanctum::actingAs($this->user($this->business('alpha'), 'owner', 'ownera'));

        $bad = [
            'https://localhost',
            'https://127.0.0.1',
            'https://192.168.1.10',
            'https://10.0.0.5',
            'https://169.254.169.254',
            'https://intranet.local',
        ];

        foreach ($bad as $url) {
            $this->postJson('/api/stores', ['platform' => 'custom', 'name' => 'x', 'store_url' => $url])
                ->assertStatus(422);
        }

        $this->postJson('/api/stores', ['platform' => 'custom', 'name' => 'x', 'store_url' => 'https://shop.example.com'])
            ->assertCreated();
    }

    public function test_custom_store_works_without_credentials(): void
    {
        Sanctum::actingAs($this->user($this->business('alpha'), 'owner', 'ownera'));

        $this->postJson('/api/stores', ['platform' => 'custom', 'name' => 'Mine', 'store_url' => 'https://mine.example.com'])
            ->assertCreated()
            ->assertJsonPath('credentials_set', []);
    }

    public function test_update_merges_credentials_and_resets_status(): void
    {
        $b = $this->business('alpha');
        $store = $this->makeStore($b, ['status' => 'connected']);

        Sanctum::actingAs($this->user($b, 'owner', 'ownera'));

        // Sirf naam badla: "connected" rehna chahiye
        $this->patchJson("/api/stores/{$store->id}", ['name' => 'Renamed'])
            ->assertOk()->assertJsonPath('status', 'connected');

        // Sirf secret badla: key purani rahe, status wapas pending
        $this->patchJson("/api/stores/{$store->id}", ['credentials' => ['consumer_secret' => 'cs_2']])
            ->assertOk()->assertJsonPath('status', 'pending');

        $fresh = Store::withoutGlobalScopes()->find($store->id);
        $this->assertSame('ck_1', $fresh->credentials['consumer_key']);
        $this->assertSame('cs_2', $fresh->credentials['consumer_secret']);
    }

    public function test_chatbot_can_link_only_own_store(): void
    {
        $a = $this->business('alpha');
        $b = $this->business('beta');
        $storeA = $this->makeStore($a);
        $storeB = $this->makeStore($b);

        Sanctum::actingAs($this->user($a, 'owner', 'ownera'));

        $this->postJson('/api/chatbots', ['name' => 'Bot', 'store_id' => $storeB->id])->assertStatus(422);

        $this->postJson('/api/chatbots', ['name' => 'Bot', 'store_id' => $storeA->id])
            ->assertCreated()
            ->assertJsonPath('store_id', $storeA->id);
    }

    public function test_deleting_store_unlinks_chatbot(): void
    {
        $a = $this->business('alpha');
        $store = $this->makeStore($a);
        $bot = Chatbot::create(['business_id' => $a->id, 'name' => 'Bot', 'store_id' => $store->id]);

        Sanctum::actingAs($this->user($a, 'owner', 'ownera'));

        $this->deleteJson("/api/stores/{$store->id}")->assertOk();

        $this->assertNull(Chatbot::withoutGlobalScopes()->find($bot->id)->store_id);
    }
}