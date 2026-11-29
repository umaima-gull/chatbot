<?php

namespace App\Jobs;

use App\Models\Document;
use App\Models\DocumentChunk;
use App\Models\KnowledgeSource;
use App\Services\AiService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Str;
use Throwable;

class IngestKnowledgeSourceJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;
    public int $timeout = 300;
    public array $backoff = [10, 60];

    public function __construct(public int $knowledgeSourceId) {}

    public function handle(AiService $ai): void
    {
        // Queue mein login user nahi hota, isliye scopes hata kar business_id se khud filter
        $source = KnowledgeSource::withoutGlobalScopes()->findOrFail($this->knowledgeSourceId);
        $source->update(['status' => 'processing', 'error' => null]);

        $documentIds = Document::withoutGlobalScopes()
            ->where('business_id', $source->business_id)
            ->where('knowledge_source_id', $source->id)
            ->pluck('id');

        $chunks = DocumentChunk::withoutGlobalScopes()
            ->where('business_id', $source->business_id)
            ->whereIn('document_id', $documentIds)
            ->orderBy('id')
            ->get(['id', 'document_id', 'content']);

        foreach ($chunks->chunk(50) as $batch) {
            $ai->ingest($source->business_id, $batch->map(fn ($c) => [
                'id'          => $c->id,
                'document_id' => $c->document_id,
                'text'        => $c->content,
            ])->values()->all());
        }

        $source->update(['status' => 'ready']);
    }

    public function failed(Throwable $e): void
    {
        KnowledgeSource::withoutGlobalScopes()
            ->whereKey($this->knowledgeSourceId)
            ->update(['status' => 'failed', 'error' => Str::limit($e->getMessage(), 500)]);
    }
}