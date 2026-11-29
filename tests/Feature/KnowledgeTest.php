<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\DocumentChunk;
use App\Models\User;
use App\Services\TextChunker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;
use Illuminate\Support\Facades\Http;
class KnowledgeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Role::create(['name' => 'owner', 'guard_name' => 'web']);
    Http::fake();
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

    public function test_chunker_splits_long_text(): void
    {
        $text = str_repeat("Ye ek jumla hai jo return policy batata hai. ", 100);

        $chunks = (new TextChunker)->chunk($text, 500, 50);

        $this->assertGreaterThan(1, count($chunks));
        foreach ($chunks as $c) {
            $this->assertLessThanOrEqual(700, mb_strlen($c));
        }
    }

    public function test_manual_knowledge_creates_chunks(): void
    {
        Sanctum::actingAs($this->owner('alpha'));

        $this->postJson('/api/knowledge/manual', [
            'title'   => 'Return Policy',
            'content' => "Return 7 din mein hoga.\n\nRefund 5 din mein aayega.",
        ])->assertCreated();

        $this->assertSame(1, DocumentChunk::count());
    }

    public function test_txt_upload_works(): void
    {
        Storage::fake('local');
        Sanctum::actingAs($this->owner('alpha'));

        $file = UploadedFile::fake()->createWithContent('faq.txt', "Shipping 3 din mein hoti hai.");

        $this->postJson('/api/knowledge/file', ['file' => $file])->assertCreated();

        $this->assertSame(1, DocumentChunk::count());
    }

    public function test_business_cannot_see_other_business_knowledge(): void
    {
        $a = $this->owner('alpha');
        $b = $this->owner('beta');

        Sanctum::actingAs($b);
        $this->postJson('/api/knowledge/manual', ['title' => 'Secret', 'content' => 'Beta ka raaz'])->assertCreated();

        Sanctum::actingAs($a);
        $this->getJson('/api/knowledge')->assertOk()->assertJsonCount(0);
        $this->assertSame(0, DocumentChunk::count());
    }
}