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
use App\Models\Document;
use App\Models\KnowledgeSource;
use ZipArchive;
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
      public function test_docx_upload_works(): void
    {
        Storage::fake('local');
        Sanctum::actingAs($this->owner('alpha'));

        $this->postJson('/api/knowledge/file', ['file' => $this->docx('Return within 7 days.')])
            ->assertCreated();

        $this->assertSame('Return within 7 days.', Document::first()->content);
    }

    public function test_pdf_upload_works(): void
    {
        Storage::fake('local');
        Sanctum::actingAs($this->owner('alpha'));

        $file = UploadedFile::fake()->createWithContent('policy.pdf', $this->pdf('Delivery takes 3 days.'));

        $this->postJson('/api/knowledge/file', ['file' => $file])->assertCreated();

        $this->assertStringContainsString('Delivery', Document::first()->content);
    }

    public function test_broken_file_is_rejected_and_not_saved(): void
    {
        Storage::fake('local');
        Sanctum::actingAs($this->owner('alpha'));

        foreach (['bad.pdf', 'bad.docx'] as $name) {
            $file = UploadedFile::fake()->createWithContent($name, 'this is not a real file');

            $this->postJson('/api/knowledge/file', ['file' => $file])
                ->assertStatus(422)
                ->assertJsonValidationErrors('file');
        }

        $this->assertSame(0, KnowledgeSource::count());
        $this->assertCount(0, Storage::allFiles());
    }

    public function test_delete_also_removes_the_stored_file(): void
    {
        Storage::fake('local');
        Sanctum::actingAs($this->owner('alpha'));

        $file = UploadedFile::fake()->createWithContent('faq.txt', 'Shipping takes 3 days.');
        $id = $this->postJson('/api/knowledge/file', ['file' => $file])->assertCreated()->json('id');
        $path = Document::first()->path;

        Storage::assertExists($path);

        $this->deleteJson("/api/knowledge/{$id}")->assertOk();

        Storage::assertMissing($path);
    }

    private function docx(string $text): UploadedFile
    {
        $tmp = tempnam(sys_get_temp_dir(), 'docx');
        $zip = new ZipArchive();
        $zip->open($tmp, ZipArchive::OVERWRITE);
        $zip->addFromString('word/document.xml', '<?xml version="1.0"?>'
            . '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            . "<w:body><w:p><w:r><w:t>{$text}</w:t></w:r></w:p></w:body></w:document>");
        $zip->close();

        $content = file_get_contents($tmp);
        unlink($tmp);

        return UploadedFile::fake()->createWithContent('policy.docx', $content);
    }

    // Test ke liye sab se chhoti sahi PDF
    private function pdf(string $text): string
    {
        $stream = "BT /F1 12 Tf 72 720 Td ({$text}) Tj ET";
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 5 0 R >> >> /Contents 4 0 R >>',
            '<< /Length ' . strlen($stream) . " >>\nstream\n{$stream}\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];

        foreach ($objects as $i => $body) {
            $offsets[] = strlen($pdf);
            $pdf .= ($i + 1) . " 0 obj\n{$body}\nendobj\n";
        }

        $xref = strlen($pdf);
        $pdf .= "xref\n0 6\n0000000000 65535 f \n";

        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf . "trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";
    }  
}