<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\Conversation;
use App\Models\SalesRequest;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminBusinessController extends Controller
{
    public function stats(): JsonResponse
    {
        return response()->json([
            'businesses_total'    => Business::count(),
            'by_status'           => Business::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'users_total'         => User::whereNotNull('business_id')->count(),
            'conversations_total' => Conversation::withoutGlobalScopes()->count(),
            'tickets_total'       => Ticket::withoutGlobalScopes()->count(),
            'sales_requests_new'  => SalesRequest::where('status', 'new')->count(),
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $query = Business::with('plan:id,name')->withCount('users')->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        return response()->json($query->paginate(20));
    }

    public function show(int $id): JsonResponse
    {
        $business = Business::with('plan')->withCount('users')->findOrFail($id);

        $business->setAttribute(
            'conversations_count',
            Conversation::withoutGlobalScopes()->where('business_id', $id)->count()
        );
        $business->setAttribute(
            'open_tickets_count',
            Ticket::withoutGlobalScopes()->where('business_id', $id)
                ->whereIn('status', ['open', 'pending', 'in_progress'])->count()
        );

        return response()->json($business);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'status'               => ['sometimes', Rule::in(['trial', 'active', 'expired', 'suspended'])],
            'plan_id'              => ['sometimes', 'nullable', 'exists:plans,id'],
            'trial_ends_at'        => ['sometimes', 'nullable', 'date'],
            'subscription_ends_at' => ['sometimes', 'nullable', 'date'],
        ]);

        $business = Business::findOrFail($id);
        $business->update($data);

        return response()->json($business->load('plan'));
    }

    public function extendTrial(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(['days' => ['required', 'integer', 'min:1', 'max:365']]);

        $business = Business::findOrFail($id);

        // Suspend kiye hue business ka trial extend karne se wo chupke se wapas chalu na ho jaye
        if ($business->status === 'suspended') {
            return response()->json(['message' => 'Pehle business ko unsuspend karein.'], 422);
        }

        $base = $business->trial_ends_at && $business->trial_ends_at->isFuture()
            ? $business->trial_ends_at
            : now();

        $business->update([
            'status'        => 'trial',
            'trial_ends_at' => $base->copy()->addDays($data['days']),
        ]);

        return response()->json($business->load('plan'));
    }
}