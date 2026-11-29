<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Customer;
use App\Models\Invitation;
use App\Models\Message;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AnalyticsController extends Controller
{
    public function overview(Request $request): JsonResponse
    {
        $days = $this->days($request);
        $since = now()->subDays($days)->startOfDay();

        $base = fn () => Conversation::where('created_at', '>=', $since);

        $total = $base()->count();

        // "Human ne sambhali": agent ne jawab diya, ya queue/human status, ya kisi ko assign hui
        $humanHandled = $base()->where(function ($q) {
            $q->whereIn('status', ['waiting_human', 'human'])
                ->orWhereNotNull('assigned_user_id')
                ->orWhereHas('messages', fn ($m) => $m->where('sender_type', 'agent'));
        })->count();

        $aiHandled = $total - $humanHandled;

        return response()->json([
            'period_days' => $days,
            'conversations' => [
                'total'                 => $total,
                'handled_by_ai'         => $aiHandled,
                'handled_by_humans'     => $humanHandled,
                'ai_share_percent'      => $total > 0 ? round($aiHandled / $total * 100, 1) : null,
                'waiting_for_human_now' => Conversation::where('status', 'waiting_human')->count(),
                'by_status'             => $this->counts($base()->selectRaw('status, count(*) as total')->groupBy('status'), 'status'),
                'by_channel'            => $this->counts($base()->selectRaw('channel, count(*) as total')->groupBy('channel'), 'channel'),
            ],
            'daily' => $this->counts(
                $base()->selectRaw('DATE(created_at) as day, count(*) as total')->groupBy('day')->orderBy('day'),
                'day'
            ),
            'messages' => $this->counts(
                Message::where('created_at', '>=', $since)->selectRaw('sender_type, count(*) as total')->groupBy('sender_type'),
                'sender_type'
            ),
            'customers' => [
                'total' => Customer::count(),
                'new'   => Customer::where('created_at', '>=', $since)->count(),
            ],
            'tickets' => [
                'open_now'  => Ticket::whereIn('status', ['open', 'pending', 'in_progress'])->count(),
                'by_status' => $this->counts(Ticket::selectRaw('status, count(*) as total')->groupBy('status'), 'status'),
            ],
        ]);
    }

    public function agents(Request $request): JsonResponse
    {
        $since = now()->subDays($this->days($request))->startOfDay();

        $users = User::where('business_id', $request->user()->business_id)
            ->whereHas('roles', fn ($q) => $q->whereIn('name', ['agent', 'manager']))
            ->orderBy('id')
            ->get(['id', 'name', 'is_active']);

        $chats = $this->counts(
            Conversation::where('created_at', '>=', $since)->whereNotNull('assigned_user_id')
                ->selectRaw('assigned_user_id, count(*) as total')->groupBy('assigned_user_id'),
            'assigned_user_id'
        );

        $replies = $this->counts(
            Message::where('sender_type', 'agent')->where('created_at', '>=', $since)
                ->selectRaw('sender_id, count(*) as total')->groupBy('sender_id'),
            'sender_id'
        );

        // resolved_at column nahi hai, isliye last update ka waqt use ho raha hai
        $resolved = $this->counts(
            Ticket::whereIn('status', ['resolved', 'closed'])->where('updated_at', '>=', $since)
                ->selectRaw('assigned_user_id, count(*) as total')->groupBy('assigned_user_id'),
            'assigned_user_id'
        );

        return response()->json($users->map(fn ($u) => [
            'id'               => $u->id,
            'name'             => $u->name,
            'is_active'        => (bool) $u->is_active,
            'conversations'    => (int) ($chats[$u->id] ?? 0),
            'replies'          => (int) ($replies[$u->id] ?? 0),
            'tickets_resolved' => (int) ($resolved[$u->id] ?? 0),
        ])->values());
    }

    public function usage(Request $request): JsonResponse
    {
        $business = $request->user()->business;
        $plan = $business->plan;

        $pendingInvites = Invitation::whereNull('accepted_at')->where('expires_at', '>', now())->count();

        return response()->json([
            'plan'                 => $plan?->only(['id', 'name']),
            'status'               => $business->status,
            'trial_ends_at'        => $business->trial_ends_at,
            'subscription_ends_at' => $business->subscription_ends_at,
            'team_members' => [
                'used'                => $business->teamMembersCount(),
                'pending_invitations' => $pendingInvites,
                'limit'               => $plan?->max_team_members,
            ],
            'knowledge_sources' => [
                'used'  => $business->knowledgeSourcesCount(),
                'limit' => $plan?->max_knowledge_sources,
            ],
            'conversations_this_month' => [
                'used'  => $business->monthlyConversationsCount(),
                'limit' => $plan?->max_monthly_conversations,
            ],
        ]);
    }

    private function days(Request $request): int
    {
        $data = $request->validate(['days' => ['sometimes', 'integer', 'min:1', 'max:365']]);

        return (int) ($data['days'] ?? 30);
    }

    /** Query ko {key => tadaad} mein badalta hai, tadaad hamesha int */
    private function counts($query, string $key)
    {
        return $query->pluck('total', $key)->map(fn ($v) => (int) $v);
    }
}