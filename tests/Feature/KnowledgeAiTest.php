<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\KnowledgeSource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;
use Throwable;

class KnowledgeAiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Role::create(['name' => 'owner', 'guard_name' => 'web']);
        config(['services.ai.key' => 'test-key', 'services.ai.url' => 'http://ai.test']);
    }

    private function owner(string $biz): User
    {
        $b = Business::create(['name' => $biz, 'slug' => $biz]);
        $u = User::create([
            'business_id' => $b->id,
            'name'        => $biz,
            'email'       => $biz . '@t.com',
            'password'    => 'password123',
        ]);
        $u->assignRole('owner');

        return $u;
    }

    public function test_saving_knowledge_sends_chunks_with_business_id_and_key(): void
    {
        Http::fake(['*/ingest' => Http::response(['ingested' => 1])]);

        $owner = $this->owner('alpha');
        Sanctum::actingAs($owner);

        $this->postJson('/api/knowledge/manual', [
            'title'   => 'Return Policy',
            'content' => 'Return 7 din mein hoga.',
        ])->assertCreated()->assertJson(['status' => 'ready']);

        Http::assertSent(function (Request $r) use ($owner) {
            return str_ends_with($r->url(), '/ingest')
                && $r['business_id'] === $owner->business_id
                && $r->header('X-API-Key') === ['test-key']
                && count($r['chunks']) >= 1;
        });
    }

    public function test_failed_ingest_marks_source_failed(): void
    {
        Http::fake(['*/ingest' => Http::response([], 500)]);

        Sanctum::actingAs($this->owner('alpha'));

        // Sync queue mein exception bahar aa sakti hai, is liye pakad rahe hain
        try {
            $this->postJson('/api/knowledge/manual', ['title' => 'x', 'content' => 'abc']);
        } catch (Throwable) {
        }

        $this->assertSame('failed', KnowledgeSource::withoutGlobalScopes()->first()->status);
    }

    public function test_search_uses_logged_in_business_not_request_value(): void
    {
        Http::fake(['*/search' => Http::response(['results' => []])]);

        $owner = $this->owner('alpha');
        Sanctum::actingAs($owner);

        $this->postJson('/api/knowledge/search', [
            'query'       => 'return?',
            'business_id' => 999, // chori ki koshish
        ])->assertOk();

        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/search')
            && $r['business_id'] === $owner->business_id);
    }

    public function test_delete_removes_vectors_first(): void
    {
        Http::fake([
            '*/ingest'      => Http::response(['ingested' => 1]),
            '*/documents/*' => Http::response(['deleted_document' => 1]),
        ]);

        $owner = $this->owner('alpha');
        Sanctum::actingAs($owner);

        $id = $this->postJson('/api/knowledge/manual', ['title' => 'x', 'content' => 'abc'])->json('id');

        $this->deleteJson("/api/knowledge/{$id}")->assertOk();

        Http::assertSent(fn (Request $r) => $r->method() === 'DELETE'
            && str_contains($r->url(), 'business_id=' . $owner->business_id));
        $this->assertNull(KnowledgeSource::withoutGlobalScopes()->find($id));
    }

    public function test_delete_is_refused_if_ai_service_fails(): void
    {
        Http::fake([
            '*/ingest'      => Http::response(['ingested' => 1]),
            '*/documents/*' => Http::response([], 500),
        ]);

        Sanctum::actingAs($this->owner('alpha'));

        $id = $this->postJson('/api/knowledge/manual', ['title' => 'x', 'content' => 'abc'])->json('id');

        $this->deleteJson("/api/knowledge/{$id}")->assertStatus(502);
        $this->assertNotNull(KnowledgeSource::withoutGlobalScopes()->find($id));
    }

    public function test_other_business_cannot_delete_my_knowledge(): void
    {
        Http::fake(['*/ingest' => Http::response(['ingested' => 1])]);

        Sanctum::actingAs($this->owner('alpha'));
        $id = $this->postJson('/api/knowledge/manual', ['title' => 'x', 'content' => 'abc'])->json('id');

        Sanctum::actingAs($this->owner('beta'));
        $this->deleteJson("/api/knowledge/{$id}")->assertNotFound();
    }
}