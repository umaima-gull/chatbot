<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\GenerateAiReplyJob;
use App\Models\Business;
use App\Models\Chatbot;
use App\Models\Conversation;
use App\Models\Customer;
use App\Models\Message;
use App\Models\Ticket;
use App\Services\HandoffService;
use App\Services\Replies\Texts;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Models\Store;

class WidgetController extends Controller
{
    public function start(Request $request): JsonResponse
    {
        $data = $request->validate([
            'public_key' => ['required', 'string', 'max:40'],
            'name'       => ['nullable', 'string', 'max:100'],
            'email'      => ['nullable', 'email', 'max:255'],
            'visitor_id' => ['nullable', 'string', 'max:64'],
        ]);

        $bot = Chatbot::withoutGlobalScopes()
            ->where('public_key', $data['public_key'])
            ->where('is_enabled', true)
            ->first();

        if (! $bot) {
            return response()->json(['message' => 'Chatbot not found.'], 404);
        }

        $business = Business::find($bot->business_id);

        if (! $business || ! $business->hasAccess()) {
            return response()->json(['message' => 'This chat is not available right now.'], 403);
        }

        if ($business->limitReached('max_monthly_conversations', $business->monthlyConversationsCount())) {
            return response()->json(['message' => 'This chat is not available right now.'], 403);
        }

        $token = Str::random(64);

        $conversation = DB::transaction(function () use ($bot, $data, $token) {
            $customer = Customer::create([
                'business_id' => $bot->business_id,
                'name'        => $data['name'] ?? 'Visitor',
                'email'       => $data['email'] ?? null,
                'visitor_id'  => $data['visitor_id'] ?? null,
            ]);

            $conversation = Conversation::create([
                'business_id'        => $bot->business_id,
                'chatbot_id'         => $bot->id,
                'customer_id'        => $customer->id,
                'channel'            => 'web',
                'status'             => 'ai',
                'session_token_hash' => hash('sha256', $token),
                'last_message_at'    => now(),
            ]);

            if ($bot->welcome_message) {
                Message::create([
                    'business_id'     => $bot->business_id,
                    'conversation_id' => $conversation->id,
                    'sender_type'     => 'ai',
                    'body'            => $bot->welcome_message,
                ]);
            }

            return $conversation;
        });

        return response()->json([
            'conversation_id' => $conversation->id,
            'session_token'   => $token, // sirf ek baar milta hai, widget isay save rakhe
            'welcome_message' => $bot->welcome_message,
        ], 201);
    }
    // Widget ko dikhne ke liye chatbot ki public settings (naam, rang, welcome message)
    public function settings(Request $request): JsonResponse
    {
               $data = $request->validate([
            'public_key' => ['required', 'string', 'max:40'],
            'site'       => ['nullable', 'string', 'max:60'],
        ]);

        $bot = Chatbot::withoutGlobalScopes()
            ->where('public_key', $data['public_key'])
            ->where('is_enabled', true)
            ->first();

        $business = $bot ? Business::find($bot->business_id) : null;

        if (! $bot || ! $business || ! $business->hasAccess()) {
            return response()->json(['message' => 'Chatbot not found.'], 404);
        }
                if (! empty($data['site'])) {
            $store = Store::withoutGlobalScopes()
                ->where('platform', 'website')
                ->where('site_key', $data['site'])
                ->where('business_id', $bot->business_id)
                ->first();

            $origin = $request->headers->get('Origin') ?: $request->headers->get('Referer');

            if ($store && $this->sameSite((string) $origin, (string) $store->store_url)
                && ($store->script_seen_at === null || $store->status !== 'connected')) {
                $store->update(['script_seen_at' => now(), 'status' => 'connected', 'last_error' => null]);
            }
        }

        // Sirf wahi cheezein jo widget par dikhti hain; instructions waghera kabhi nahi
        return response()->json([
            'name'                  => $bot->name,
            'brand_color'           => $bot->brand_color,
            'welcome_message'       => $bot->welcome_message,
            'human_handoff_enabled' => (bool) $bot->human_handoff_enabled,
        ]);
    }



    public function messages(Request $request): JsonResponse
    {
        $conversation = $this->authorizeConversation($request);

        if (! $conversation) {
            return response()->json(['message' => 'Access denied.'], 403);
        }

        $messages = Message::withoutGlobalScopes()
            ->where('conversation_id', $conversation->id)
            ->where('business_id', $conversation->business_id)
            ->orderBy('id')
            ->get(['id', 'sender_type', 'body', 'created_at']);

        return response()->json([
            'status'   => $conversation->status,
            'messages' => $messages,
        ]);
    }

    public function send(Request $request): JsonResponse
    {
        $request->validate(['body' => ['required', 'string', 'max:2000']]);

        $conversation = $this->authorizeConversation($request);

        if (! $conversation) {
            return response()->json(['message' => 'Access denied.'], 403);
        }

        if ($conversation->status === 'closed') {
            return response()->json(['message' => 'This chat has been closed.'], 422);
        }

        $message = Message::create([
            'business_id'     => $conversation->business_id,
            'conversation_id' => $conversation->id,
            'sender_type'     => 'customer',
            'body'            => $request->input('body'),
        ]);

        $conversation->update(['last_message_at' => now()]);

        // Sirf tab AI jawab de jab chat AI ke paas ho (human ne le li ho to nahi)
        if ($conversation->status === 'ai') {
            GenerateAiReplyJob::dispatch($message->id);
        }

        return response()->json($message->only(['id', 'sender_type', 'body', 'created_at']), 201);
    }

    public function requestHuman(Request $request, HandoffService $handoff): JsonResponse
    {
        $conversation = $this->authorizeConversation($request);

        if (! $conversation) {
            return response()->json(['message' => 'Access denied.'], 403);
        }

        $bot = Chatbot::withoutGlobalScopes()->find($conversation->chatbot_id);

        if (! $bot || ! $bot->human_handoff_enabled) {
            return response()->json(['message' => 'Human support is not available.'], 422);
        }

        $ticket = null;

        if ($conversation->status === 'ai') {
            $ticket = $handoff->request($conversation);
            $conversation->refresh();
        }

        $response = ['status' => $conversation->status];

        if ($ticket) {
            $response['ticket_number'] = $ticket->number;
        }

        return response()->json($response);
    }

    public function createTicket(Request $request, HandoffService $handoff): JsonResponse
    {
        $request->validate([
            'subject'     => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
        ]);

        $conversation = $this->authorizeConversation($request);

        if (! $conversation) {
            return response()->json(['message' => 'Access denied.'], 403);
        }

        $ticket = Ticket::create([
            'business_id'     => $conversation->business_id,
            'customer_id'     => $conversation->customer_id,
            'conversation_id' => $conversation->id,
            'subject'         => $request->input('subject'),
            'description'     => $request->input('description'),
        ]);

        Message::create([
            'business_id'     => $conversation->business_id,
            'conversation_id' => $conversation->id,
            'sender_type'     => 'system',
            'body'            => Texts::get('ticket_created', ['number' => $ticket->number]),
        ]);

        $handoff->notifyTicketCreated($ticket);

        return response()->json(['ticket_number' => $ticket->number], 201);
    }

    // conversation_id + session_token dono sahi hon tabhi access milega
    private function authorizeConversation(Request $request): ?Conversation
    {
        $data = $request->validate([
            'conversation_id' => ['required', 'integer'],
            'session_token'   => ['required', 'string', 'max:100'],
        ]);

        $conversation = Conversation::withoutGlobalScopes()->find($data['conversation_id']);

        if (! $conversation) {
            return null;
        }

        $given = hash('sha256', $data['session_token']);

        return hash_equals($conversation->session_token_hash, $given) ? $conversation : null;
    }
       private function sameSite(string $from, string $registered): bool
    {
        $clean = fn (string $u) => preg_replace('/^www\./', '', strtolower((string) parse_url($u, PHP_URL_HOST)));

        $a = $clean($from);

        return $a !== '' && $a === $clean($registered);
    } 
}