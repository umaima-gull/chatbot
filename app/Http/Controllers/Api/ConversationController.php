<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ConversationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = Conversation::with('customer:id,name,email')->latest('last_message_at');

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        // Agent sirf apni assigned ya queue mein intezar karti chats dekhta hai
        if ($user->hasRole('agent')) {
            $query->where(function ($q) use ($user) {
                $q->where('assigned_user_id', $user->id)
                  ->orWhere(function ($q2) {
                      $q2->whereNull('assigned_user_id')->where('status', 'waiting_human');
                  });
            });
        }

        return response()->json($query->get());
    }

    public function messages(Request $request, int $id): JsonResponse
    {
        $conversation = $this->findFor($request, $id);

        return response()->json(
            $conversation->messages()->orderBy('id')->get(['id', 'sender_type', 'sender_id', 'body', 'created_at'])
        );
    }

    public function reply(Request $request, int $id): JsonResponse
    {
        $request->validate(['body' => ['required', 'string', 'max:2000']]);

        $conversation = $this->findFor($request, $id);

        if ($conversation->status === 'closed') {
            return response()->json(['message' => 'Chat band hai.'], 422);
        }

        $conversation->update([
            'status'           => 'human',
            'assigned_user_id' => $conversation->assigned_user_id ?? $request->user()->id,
            'last_message_at'  => now(),
        ]);

        $message = Message::create([
            'business_id'     => $conversation->business_id,
            'conversation_id' => $conversation->id,
            'sender_type'     => 'agent',
            'sender_id'       => $request->user()->id,
            'body'            => $request->input('body'),
        ]);

        return response()->json($message, 201);
    }

    public function assign(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(['user_id' => ['required', 'integer']]);

        $conversation = Conversation::findOrFail($id);

        // Sirf apne business ka agent/manager
        $target = User::where('business_id', $request->user()->business_id)
            ->where('is_active', true)
            ->findOrFail($data['user_id']);

        if (! $target->hasAnyRole(['agent', 'manager'])) {
            return response()->json(['message' => 'Sirf agent ya manager ko assign kar sakte hain.'], 422);
        }

        $conversation->update([
            'assigned_user_id' => $target->id,
            'status'           => $conversation->status === 'waiting_human' ? 'human' : $conversation->status,
        ]);

        return response()->json($conversation);
    }

    public function close(Request $request, int $id): JsonResponse
    {
        $conversation = $this->findFor($request, $id);
        $conversation->update(['status' => 'closed']);

        return response()->json($conversation);
    }

    private function findFor(Request $request, int $id): Conversation
    {
        $conversation = Conversation::findOrFail($id); // scope: dusre business ka 404
        $user = $request->user();

        if ($user->hasRole('agent')) {
            $mine = $conversation->assigned_user_id === $user->id;
            $inQueue = $conversation->assigned_user_id === null && $conversation->status === 'waiting_human';

            abort_unless($mine || $inQueue, 403, 'Ye chat aap ki nahi hai.');
        }

        return $conversation;
    }
}