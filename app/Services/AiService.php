<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

class AiService
{
    private function http(): PendingRequest
    {
        return Http::baseUrl(config('services.ai.url'))
            ->withHeaders(['X-API-Key' => (string) config('services.ai.key')])
            ->acceptJson()
            ->timeout(120);
    }

    /** $chunks = [['id' => 1, 'document_id' => 5, 'text' => '...'], ...] */
    public function ingest(int $businessId, array $chunks): void
    {
        $this->http()->post('/ingest', [
            'business_id' => $businessId,
            'chunks'      => $chunks,
        ])->throw();
    }

    public function search(int $businessId, string $query, int $limit = 5): array
    {
        return $this->http()->post('/search', [
            'business_id' => $businessId,
            'query'       => $query,
            'limit'       => $limit,
        ])->throw()->json('results') ?? [];
    }

    public function deleteDocument(int $businessId, int $documentId): void
    {
        $this->http()
            ->delete("/documents/{$documentId}?business_id={$businessId}")
            ->throw();
    }
}