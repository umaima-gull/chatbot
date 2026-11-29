<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    private function makeTenant(string $name): array
    {
        $business = Business::create([
            'name' => $name,
            'slug' => strtolower($name),
        ]);

        $user = User::create([
            'business_id' => $business->id,
            'name'        => $name . ' Owner',
            'email'       => strtolower($name) . '@test.com',
            'password'    => 'password123',
        ]);

        Customer::withoutGlobalScopes()->create([
            'business_id' => $business->id,
            'name'        => $name . ' Customer',
        ]);

        return [$business, $user];
    }

    public function test_user_sees_only_own_business_customers(): void
    {
        [, $userA] = $this->makeTenant('Alpha');
        [, $userB] = $this->makeTenant('Beta');

        $this->actingAs($userA);

        $this->assertSame(1, Customer::count());
        $this->assertSame('Alpha Customer', Customer::first()->name);
    }

    public function test_user_cannot_find_other_business_customer_by_id(): void
    {
        [, $userA] = $this->makeTenant('Alpha');
        [$businessB] = $this->makeTenant('Beta');

        $betaCustomerId = Customer::withoutGlobalScopes()
            ->where('business_id', $businessB->id)->value('id');

        $this->actingAs($userA);

        $this->assertNull(Customer::find($betaCustomerId));
    }

    public function test_new_records_get_business_id_automatically(): void
    {
        [$businessA, $userA] = $this->makeTenant('Alpha');

        $this->actingAs($userA);

        $customer = Customer::create(['name' => 'New One']);

        $this->assertSame($businessA->id, $customer->business_id);
    }

    public function test_register_and_login_flow(): void
    {
         \Spatie\Permission\Models\Role::create(['name' => 'owner', 'guard_name' => 'web']);
        $response = $this->postJson('/api/register', [
            'business_name'         => 'My Shop',
            'name'                  => 'Ali',
            'email'                 => 'ali@shop.com',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertCreated()->assertJsonStructure(['user', 'token']);

        $this->postJson('/api/login', [
            'email'    => 'ali@shop.com',
            'password' => 'password123',
        ])->assertOk()->assertJsonStructure(['token']);
    }
}