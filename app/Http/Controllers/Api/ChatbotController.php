<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Chatbot;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
class ChatbotController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Chatbot::all());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->rules($request);

        return response()->json(Chatbot::create($data), 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $bot = Chatbot::findOrFail($id); // scope ki wajah se dusre business ka 404 dega
        $bot->update($this->rules($request));

        return response()->json($bot);
    }

    private function rules(Request $request): array
    {
        return $request->validate([
            'name'                  => ['sometimes', 'string', 'max:100'],
             'store_id'              => ['sometimes', 'nullable', Rule::exists('stores', 'id')->where('business_id', $request->user()->business_id)],
            'welcome_message'       => ['nullable', 'string', 'max:500'],
           
            'tone'                  => ['sometimes', 'string', 'max:30'],
            'instructions'          => ['nullable', 'string', 'max:5000'],
            'brand_color'           => ['sometimes', 'string', 'max:9'],
            'is_enabled'            => ['sometimes', 'boolean'],
            'human_handoff_enabled' => ['sometimes', 'boolean'],
        ]);
    }
}