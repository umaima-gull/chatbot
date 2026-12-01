<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Store;
use App\Models\User;
use App\Services\Stores\StoreConnector;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StoreConnectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['owner', 'manager'] as $r) {
            Role::findOrCreate($r, 'web');
        }

        // Asli DNS ki jagah ek public IP
        StoreConnector::$resolver = fn () => ['93.184.216.34'];
    }

    protected function tearDown(): void
    {
        StoreConnector::$resolver = null;

        parent::tearDown();
    }

    private function owner(string $name = 'alpha'): User
    {
        $b = Business::create(['name' => $name, 'slug' => $name]);
        $u = User::create([
            'business_id' => $b->id,
            'name'        => $name,
            'email'       => $name . '@t.com',
            'password'    => 'password123',
        ]);
        $u->assignRole('owner');

        return $u;
    }

    private function store(User $owner, string $platform, string $url, array $credentials): Store
    {
        return Store::withoutGlobalScopes()->create([
            'business_id' => $owner->business_id,
            'platform'    => $platform,
            'name'        => 'Test store',
            'store_url'   => $url,
            'credentials' => $credentials,
        ]);
    }

    private function wooStore(User $owner, string $url = 'https://shop.example.com'): Store
    {
        return $this->store($owner, 'woocommerce', $url, ['consumer_key' => 'ck_key', 'consumer_secret' => 'cs_secret']);
    }

    private function shopNode(array $extra = []): array
    {
        return array_merge([
            'name'                     => '#1001',
            'createdAt'                => '2026-11-20T10:00:00Z',
            'cancelledAt'              => null,
            'email'                    => 'sara@x.com',
            'displayFinancialStatus'   => 'PAID',
            'displayFulfillmentStatus' => 'FULFILLED',
            'totalPriceSet'            => ['shopMoney' => ['amount' => '2450.0', 'currencyCode' => 'PKR']],
            'lineItems'                => ['nodes' => [['name' => 'Vitamin C Serum', 'quantity' => 2]]],
            'fulfillments'             => [['trackingInfo' => [['company' => 'TCS', 'number' => 'T123', 'url' => 'https://tcs.example/T123']]]],
        ], $extra);
    }

    public function test_woocommerce_https_uses_basic_auth_and_marks_connected(): void
    {
        Http::fake([
            'https://shop.example.com/wp-json/wc/v3/orders*' => Http::response([], 200),
            'https://shop.example.com/wp-json'               => Http::response(['name' => 'Glow Store']),
        ]);

        $owner = $this->owner();
        $store = $this->wooStore($owner);
        Sanctum::actingAs($owner);

        $this->postJson("/api/stores/{$store->id}/test")
            ->assertOk()
            ->assertJson(['status' => 'connected', 'shop' => ['name' => 'Glow Store']]);

        Http::assertSent(fn (Request $r) => str_contains($r->url(), '/wc/v3/orders')
            && str_starts_with($r->header('Authorization')[0] ?? '', 'Basic '));

        $this->assertSame('connected', Store::withoutGlobalScopes()->find($store->id)->status);
    }

    public function test_woocommerce_http_uses_a_valid_oauth_signature(): void
    {
        Http::fake([
            'http://woo.test/wp-json/wc/v3/orders*' => Http::response([], 200),
            'http://woo.test/wp-json'               => Http::response(['name' => 'Woo Local']),
        ]);

        $owner = $this->owner();
        $store = $this->wooStore($owner, 'http://woo.test');
        Sanctum::actingAs($owner);

        $this->postJson("/api/stores/{$store->id}/test")->assertOk();

        Http::assertSent(function (Request $r) {
            if (! str_contains($r->url(), '/wc/v3/orders')) {
                return false;
            }

            parse_str((string) parse_url($r->url(), PHP_URL_QUERY), $q);
            $signature = $q['oauth_signature'] ?? '';
            unset($q['oauth_signature']);

            $encoded = [];
            foreach ($q as $k => $v) {
                $encoded[rawurlencode($k)] = rawurlencode($v);
            }
            ksort($encoded, SORT_STRING);

            $pairs = [];
            foreach ($encoded as $k => $v) {
                $pairs[] = "$k=$v";
            }

            $base = 'GET&' . rawurlencode('http://woo.test/wp-json/wc/v3/orders') . '&' . rawurlencode(implode('&', $pairs));
            $expected = base64_encode(hash_hmac('sha256', $base, rawurlencode('cs_secret') . '&', true));

            return ($q['oauth_consumer_key'] ?? null) === 'ck_key'
                && ($q['oauth_signature_method'] ?? null) === 'HMAC-SHA256'
                && hash_equals($expected, $signature)
                && ! $r->hasHeader('Authorization');
        });
    }

    public function test_wrong_woocommerce_keys_mark_the_store_as_error(): void
    {
        Http::fake(['https://shop.example.com/*' => Http::response(['message' => 'Consumer key is invalid.'], 401)]);

        $owner = $this->owner();
        $store = $this->wooStore($owner);
        Sanctum::actingAs($owner);

        $res = $this->postJson("/api/stores/{$store->id}/test")->assertStatus(422)->assertJson(['status' => 'error']);

        $this->assertStringContainsString('rejected', $res->json('message'));

        $fresh = Store::withoutGlobalScopes()->find($store->id);
        $this->assertSame('error', $fresh->status);
        $this->assertStringContainsString('rejected', $fresh->last_error);
    }

    public function test_missing_woocommerce_plugin_explains_permalinks(): void
    {
        Http::fake(['https://shop.example.com/*' => Http::response(['code' => 'rest_no_route'], 404)]);

        $owner = $this->owner();
        $store = $this->wooStore($owner);
        Sanctum::actingAs($owner);

        $res = $this->postJson("/api/stores/{$store->id}/test")->assertStatus(422);

        $this->assertStringContainsString('Permalinks', $res->json('message'));
    }

    public function test_woocommerce_order_lookup_returns_a_clean_order(): void
    {
        Http::fake([
            'https://shop.example.com/wp-json/wc/v3/orders/1042' => Http::response([
                'number'           => '1042',
                'status'           => 'processing',
                'total'            => '2450.00',
                'currency'         => 'PKR',
                'date_paid'        => '2026-11-20T09:05:00',
                'date_created_gmt' => '2026-11-20T09:00:00',
                'billing'          => ['email' => 'sara@x.com'],
                'line_items'       => [['name' => 'Vitamin C Serum', 'quantity' => 2]],
            ]),
        ]);

        $owner = $this->owner();
        $store = $this->wooStore($owner);
        Sanctum::actingAs($owner);

        $this->postJson("/api/stores/{$store->id}/lookup-order", ['number' => '#1042'])
            ->assertOk()
            ->assertJson([
                'number'       => '#1042',
                'status_label' => 'Being prepared',
                'payment'      => 'paid',
                'email'        => 'sara@x.com',
                'placed_at'    => '2026-11-20T09:00:00Z',
                'items'        => [['name' => 'Vitamin C Serum', 'quantity' => 2]],
            ]);
    }

    public function test_unknown_order_is_404_and_bad_numbers_are_rejected(): void
    {
        Http::fake([
            'https://shop.example.com/wp-json/wc/v3/orders/9999' => Http::response(['code' => 'woocommerce_rest_shop_order_invalid_id'], 404),
        ]);

        $owner = $this->owner();
        $store = $this->wooStore($owner);
        Sanctum::actingAs($owner);

        $this->postJson("/api/stores/{$store->id}/lookup-order", ['number' => '9999'])->assertNotFound();
        $this->postJson("/api/stores/{$store->id}/lookup-order", ['number' => 'abc'])->assertStatus(422);
    }

    public function test_shopify_gets_a_token_once_and_uses_it(): void
    {
        Http::fake([
            'my-shop.myshopify.com/admin/oauth/access_token' => Http::response(['access_token' => 'shpat_abc', 'expires_in' => 86399]),
            'my-shop.myshopify.com/admin/api/*'              => Http::response(['data' => ['shop' => ['name' => 'My Shop']]]),
        ]);

        $owner = $this->owner();
        $store = $this->store($owner, 'shopify', 'https://my-shop.myshopify.com', ['client_id' => 'cid', 'client_secret' => 'csecret']);
        Sanctum::actingAs($owner);

        $this->postJson("/api/stores/{$store->id}/test")->assertOk()->assertJson(['shop' => ['name' => 'My Shop']]);
        $this->postJson("/api/stores/{$store->id}/test")->assertOk();

        Http::assertSent(fn (Request $r) => str_contains($r->url(), '/graphql.json')
            && $r->header('X-Shopify-Access-Token') === ['shpat_abc']);

        $this->assertSame(
            1,
            Http::recorded(fn ($request) => str_contains($request->url(), '/oauth/access_token'))->count()
        );
    }

    public function test_shopify_token_refusal_explains_the_organization_rule(): void
    {
        Http::fake(['my-shop.myshopify.com/admin/oauth/access_token' => Http::response(['error' => 'shop_not_permitted'], 400)]);

        $owner = $this->owner();
        $store = $this->store($owner, 'shopify', 'https://my-shop.myshopify.com', ['client_id' => 'cid', 'client_secret' => 'csecret']);
        Sanctum::actingAs($owner);

        $res = $this->postJson("/api/stores/{$store->id}/test")->assertStatus(422);

        $this->assertStringContainsString('same Shopify organization', $res->json('message'));
    }

    public function test_shopify_order_lookup_returns_status_and_tracking(): void
    {
        Http::fake(['my-shop.myshopify.com/admin/api/*' => Http::response(['data' => ['orders' => ['nodes' => [
            $this->shopNode(['name' => '#10010']),
            $this->shopNode(),
        ]]]])]);

        $owner = $this->owner();
        $store = $this->store($owner, 'shopify', 'https://my-shop.myshopify.com', ['access_token' => 'shpat_abc']);
        Sanctum::actingAs($owner);

        $this->postJson("/api/stores/{$store->id}/lookup-order", ['number' => '1001'])
            ->assertOk()
            ->assertJson([
                'number'       => '#1001',
                'status'       => 'fulfilled',
                'status_label' => 'Shipped',
                'payment'      => 'paid',
                'total'        => '2450.0',
                'currency'     => 'PKR',
                'email'        => 'sara@x.com',
                'tracking'     => [['company' => 'TCS', 'number' => 'T123']],
            ]);
    }

    public function test_shopify_without_email_permission_still_returns_the_order(): void
    {
        $denied = ['errors' => [['message' => 'Access denied for email field.', 'extensions' => ['code' => 'ACCESS_DENIED']]]];

        Http::fake(['my-shop.myshopify.com/admin/api/*' => Http::sequence()
            ->push($denied)
            ->push(['data' => ['orders' => ['nodes' => [$this->shopNode(['email' => null])]]]]),
        ]);

        $owner = $this->owner();
        $store = $this->store($owner, 'shopify', 'https://my-shop.myshopify.com', ['access_token' => 'shpat_abc']);
        Sanctum::actingAs($owner);

        $res = $this->postJson("/api/stores/{$store->id}/lookup-order", ['number' => '1001'])->assertOk();

        $this->assertNull($res->json('email'));
        $this->assertStringContainsString('customer email', $res->json('warning'));
    }

    public function test_private_addresses_are_refused_without_any_request(): void
    {
        Http::fake();
        StoreConnector::$resolver = fn () => ['10.0.0.5'];

        $owner = $this->owner();
        $store = $this->wooStore($owner);
        Sanctum::actingAs($owner);

        $res = $this->postJson("/api/stores/{$store->id}/test")->assertStatus(422);

        $this->assertStringContainsString('private network', $res->json('message'));
        Http::assertNothingSent();
    }

    public function test_other_business_and_non_owners_cannot_use_my_store(): void
    {
        $owner = $this->owner('alpha');
        $store = $this->wooStore($owner);

        Sanctum::actingAs($this->owner('beta'));
        $this->postJson("/api/stores/{$store->id}/test")->assertNotFound();
        $this->postJson("/api/stores/{$store->id}/lookup-order", ['number' => '1'])->assertNotFound();

        $manager = User::create([
            'business_id' => $owner->business_id,
            'name'        => 'Mgr',
            'email'       => 'mgr@t.com',
            'password'    => 'password123',
        ]);
        $manager->assignRole('manager');

        Sanctum::actingAs($manager);
        $this->postJson("/api/stores/{$store->id}/test")->assertForbidden();
    }

    public function test_shopify_can_be_saved_with_a_client_pair_or_a_token(): void
    {
        Sanctum::actingAs($this->owner());

        $base = ['platform' => 'shopify', 'name' => 'S', 'store_url' => 'https://my-shop.myshopify.com'];

        $this->postJson('/api/stores', $base + ['credentials' => ['client_id' => 'a', 'client_secret' => 'b']])
            ->assertCreated()
            ->assertJsonPath('credentials_set', ['client_id', 'client_secret']);

        $this->postJson('/api/stores', $base + ['credentials' => ['client_id' => 'a']])->assertStatus(422);
    }

    public function test_local_environment_allows_a_local_http_woocommerce_site_only(): void
    {
        $this->app->detectEnvironment(fn () => 'local');
        Sanctum::actingAs($this->owner());

        $this->postJson('/api/stores', [
            'platform'    => 'woocommerce',
            'name'        => 'Local WP',
            'store_url'   => 'http://localhost:8081',
            'credentials' => ['consumer_key' => 'ck', 'consumer_secret' => 'cs'],
        ])->assertCreated();

        $this->postJson('/api/stores', [
            'platform'    => 'shopify',
            'name'        => 'S',
            'store_url'   => 'http://my-shop.myshopify.com',
            'credentials' => ['access_token' => 't'],
        ])->assertStatus(422);
    }
}