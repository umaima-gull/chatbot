<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Chatbot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WidgetConfigTest extends TestCase
{
    use RefreshDatabase;

    private function makeBot(array $bot = [], array $business = []): Chatbot
    {
        $b = Business::create(array_merge(['name' => 'alpha', 'slug' => 'alpha'], $business));

        return Chatbot::create(array_merge([
            'business_id'     => $b->id,
            'name'            => 'Glow Bot',
            'welcome_message' => 'Hello!',
            'brand_color'     => '#0d9488',
            'instructions'    => 'secret internal instructions',
        ], $bot));
    }

    public function test_returns_only_public_settings(): void
    {
        $bot = $this->makeBot();

        $this->getJson('/api/widget/config?public_key=' . $bot->public_key)
            ->assertOk()
            ->assertExactJson([
                'name'                  => 'Glow Bot',
                'brand_color'           => '#0d9488',
                'welcome_message'       => 'Hello!',
                'human_handoff_enabled' => true,
            ]);
    }

    public function test_unknown_key_is_not_found(): void
    {
        $this->getJson('/api/widget/config?public_key=cb_wrong')->assertNotFound();
    }

    public function test_disabled_chatbot_is_not_found(): void
    {
        $bot = $this->makeBot(['is_enabled' => false]);

        $this->getJson('/api/widget/config?public_key=' . $bot->public_key)->assertNotFound();
    }

    public function test_expired_business_is_not_found(): void
    {
        $bot = $this->makeBot([], ['status' => 'expired']);

        $this->getJson('/api/widget/config?public_key=' . $bot->public_key)->assertNotFound();
    }

    public function test_key_is_required(): void
    {
        $this->getJson('/api/widget/config')->assertStatus(422);
    }
}