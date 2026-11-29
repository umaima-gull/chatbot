<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\IngestKnowledgeSourceJob;
use App\Models\Document;
use App\Models\KnowledgeSource;
use App\Services\AiService;
use App\Services\TextChunker;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class KnowledgeController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(
            KnowledgeSource::withCount('documents')->latest()->get()
        );
    }

    // Manual text / Q&A
    public function storeManual(Request $request, TextChunker $chunker): JsonResponse
    {
        $data = $request->validate([
            'title'   => ['required', 'string', 'max:255'],
            'content' => ['required', 'string', 'max:50000'],
        ]);
                if ($blocked = $this->planLimitResponse($request)) {
            return $blocked;
        }

        $source = $this->saveText($chunker, 'manual', $data['title'], $data['content']);

        return response()->json($source->fresh()->loadCount('documents'), 201);
    }

    // TXT file upload (PDF/DOCX baad mein)
    public function storeFile(Request $request, TextChunker $chunker): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:txt', 'max:5120'], // 5 MB
        ]);
                if ($blocked = $this->planLimitResponse($request)) {
            return $blocked;
        }

        $file = $request->file('file');
        $content = file_get_contents($file->getRealPath());

        $source = $this->saveText(
            $chunker,
            'document',
            $file->getClientOriginalName(),
            $content,
            $file->getClientOriginalName(),
            $file->store('knowledge/' . $request->user()->business_id),
            $file->getClientMimeType()
        );

        return response()->json($source->fresh()->loadCount('documents'), 201);
    }

    // Test search: business_id hamesha logged-in user se, request se kabhi nahi
    public function search(Request $request, AiService $ai): JsonResponse
    {
        $data = $request->validate([
            'query' => ['required', 'string', 'max:1000'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:10'],
        ]);

        try {
            $results = $ai->search($request->user()->business_id, $data['query'], $data['limit'] ?? 5);
        } catch (Throwable $e) {
            report($e);

            return response()->json(['message' => 'AI service abhi available nahi hai.'], 502);
        }

        return response()->json(['results' => $results]);
    }

    public function destroy(AiService $ai, int $id): JsonResponse
    {
        $source = KnowledgeSource::findOrFail($id); // dusre business ka 404

        // Pehle vectors delete, warna purana knowledge search mein aata rahega
        try {
            foreach ($source->documents()->pluck('id') as $documentId) {
                $ai->deleteDocument($source->business_id, $documentId);
            }
        } catch (Throwable $e) {
            report($e);

            return response()->json(['message' => 'AI service se delete nahi ho saka, baad mein dobara koshish karein.'], 502);
        }

        $source->delete();

        return response()->json(['message' => 'Delete ho gaya.']);
    }

    private function saveText(
        TextChunker $chunker,
        string $type,
        string $title,
        string $content,
        ?string $originalName = null,
        ?string $path = null,
        ?string $mime = null
    ): KnowledgeSource {
        $source = DB::transaction(function () use ($chunker, $type, $title, $content, $originalName, $path, $mime) {
            $source = KnowledgeSource::create([
                'type'   => $type,
                'title'  => $title,
                'status' => 'processing',
            ]);

            $document = Document::create([
                'knowledge_source_id' => $source->id,
                'original_name'       => $originalName,
                'path'                => $path,
                'mime'                => $mime,
                'content'             => $content,
            ]);

            foreach ($chunker->chunk($content) as $i => $text) {
                $document->chunks()->create([
                    'position' => $i,
                    'content'  => $text,
                ]);
            }

            return $source;
        });

        // Transaction ke baad, taake job ko poora data mile
        IngestKnowledgeSourceJob::dispatch($source->id);

        return $source;
    }
        private function planLimitResponse(Request $request): ?JsonResponse
    {
        $business = $request->user()->business;

        if ($business && $business->limitReached('max_knowledge_sources', $business->knowledgeSourcesCount())) {
            return response()->json(['message' => 'Aap ke plan ki knowledge sources ki limit poori ho chuki hai.'], 422);
        }

        return null;
    }
}