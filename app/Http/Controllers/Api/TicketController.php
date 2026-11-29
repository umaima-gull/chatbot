<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Models\TicketReply;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Mail\TicketReplyMail;
use App\Models\Customer;
use Illuminate\Support\Facades\Mail;

class TicketController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Ticket::with('customer:id,name,email')->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        // Agent sirf apne ya unassigned tickets dekhta hai
        if ($user->hasRole('agent')) {
            $query->where(function ($q) use ($user) {
                $q->where('assigned_user_id', $user->id)->orWhereNull('assigned_user_id');
            });
        }

        return response()->json($query->get());
    }

    public function show(Request $request, int $id): JsonResponse
    {
        return response()->json($this->findFor($request, $id)->load('customer', 'replies'));
    }

    public function reply(Request $request, int $id): JsonResponse
    {
        $request->validate(['body' => ['required', 'string', 'max:5000']]);

        $ticket = $this->findFor($request, $id);

        if ($ticket->status === 'closed') {
            return response()->json(['message' => 'Ticket band hai.'], 422);
        }

        $reply = TicketReply::create([
            'business_id' => $ticket->business_id,
            'ticket_id'   => $ticket->id,
            'user_id'     => $request->user()->id,
            'body'        => $request->input('body'),
        ]);

        $ticket->update([
            'assigned_user_id' => $ticket->assigned_user_id ?? $request->user()->id,
            'status'           => $ticket->status === 'open' ? 'in_progress' : $ticket->status,
        ]);
                $customer = Customer::withoutGlobalScopes()
            ->where('business_id', $ticket->business_id)
            ->find($ticket->customer_id);

        if ($customer?->email) {
            Mail::to($customer->email)->queue(
                new TicketReplyMail($customer->name, $ticket->number, $reply->body)
            );
        }

        return response()->json($reply, 201);
    }

    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(Ticket::STATUSES)],
        ]);

        $ticket = $this->findFor($request, $id);
        $ticket->update(['status' => $data['status']]);

        return response()->json($ticket);
    }

    public function assign(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(['user_id' => ['required', 'integer']]);

        $ticket = Ticket::findOrFail($id);

        $target = User::where('business_id', $request->user()->business_id)
            ->where('is_active', true)
            ->findOrFail($data['user_id']);

        if (! $target->hasAnyRole(['agent', 'manager'])) {
            return response()->json(['message' => 'Sirf agent ya manager ko assign kar sakte hain.'], 422);
        }

        $ticket->update(['assigned_user_id' => $target->id]);

        return response()->json($ticket);
    }

    private function findFor(Request $request, int $id): Ticket
    {
        $ticket = Ticket::findOrFail($id); // scope: dusre business ka 404
        $user = $request->user();

        if ($user->hasRole('agent')) {
            abort_unless(
                $ticket->assigned_user_id === null || $ticket->assigned_user_id === $user->id,
                403,
                'Ye ticket aap ka nahi hai.'
            );
        }

        return $ticket;
    }
}