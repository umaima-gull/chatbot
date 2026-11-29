<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SalesRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SalesRequestController extends Controller
{
    // Public "Contact Sales" form
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'    => ['required', 'string', 'max:255'],
            'email'   => ['required', 'email', 'max:255'],
            'phone'   => ['nullable', 'string', 'max:30'],
            'plan_id' => ['nullable', 'exists:plans,id'],
            'message' => ['nullable', 'string', 'max:2000'],
        ]);

        SalesRequest::create($data);

        return response()->json(['message' => 'Aap ki request mil gayi hai. Hamari team jald rabta karegi.'], 201);
    }

    // Super Admin
    public function index(Request $request): JsonResponse
    {
        $query = SalesRequest::latest();

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        return response()->json($query->paginate(20));
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['new', 'contacted', 'agreed', 'closed'])],
        ]);

        $sales = SalesRequest::findOrFail($id);
        $sales->update($data);

        return response()->json($sales);
    }
}