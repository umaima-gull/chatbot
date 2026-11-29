<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PlanController extends Controller
{
    // Public pricing page
    public function index(): JsonResponse
    {
        return response()->json(Plan::where('is_active', true)->orderBy('id')->get());
    }

    // Super Admin: sab plans
    public function adminIndex(): JsonResponse
    {
        return response()->json(Plan::orderBy('id')->get());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'                      => ['required', 'string', 'max:100'],
            'slug'                      => ['required', 'alpha_dash', 'max:100', 'unique:plans,slug'],
            'description'               => ['nullable', 'string', 'max:1000'],
            'max_team_members'          => ['required', 'integer', 'min:1'],
            'max_knowledge_sources'     => ['required', 'integer', 'min:1'],
            'max_monthly_conversations' => ['required', 'integer', 'min:1'],
            'is_active'                 => ['sometimes', 'boolean'],
        ]);

        return response()->json(Plan::create($data), 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'name'                      => ['sometimes', 'string', 'max:100'],
            'slug'                      => ['sometimes', 'alpha_dash', 'max:100', Rule::unique('plans', 'slug')->ignore($id)],
            'description'               => ['nullable', 'string', 'max:1000'],
            'max_team_members'          => ['sometimes', 'integer', 'min:1'],
            'max_knowledge_sources'     => ['sometimes', 'integer', 'min:1'],
            'max_monthly_conversations' => ['sometimes', 'integer', 'min:1'],
            'is_active'                 => ['sometimes', 'boolean'],
        ]);

        $plan = Plan::findOrFail($id);
        $plan->update($data);

        return response()->json($plan);
    }
}