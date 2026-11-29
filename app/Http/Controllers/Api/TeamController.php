<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\InvitationMail;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TeamController extends Controller
{
    // Team ki list (apne business ke users)
    public function index(Request $request): JsonResponse
    {
        $users = User::where('business_id', $request->user()->business_id)
            ->with('roles:id,name')
            ->get(['id', 'name', 'email', 'is_active', 'is_available', 'last_seen_at']);

        $users->each(fn (User $u) => $u->append('online'));

        return response()->json($users);
    }

    // Invite bhejna
    public function invite(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'unique:users,email'],
            'role'  => ['required', Rule::in(['manager', 'agent'])],
        ]);

        $actor = $request->user();

        // Manager sirf agent invite kar sakta hai
        if ($actor->hasRole('manager') && $data['role'] !== 'agent') {
            return response()->json(['message' => 'Manager sirf agent invite kar sakta hai.'], 403);
        }

        $plan = $actor->business?->plan;

        if ($plan) {
            $used = User::where('business_id', $actor->business_id)->count()
                + Invitation::whereNull('accepted_at')->where('expires_at', '>', now())->count();

            if ($used >= $plan->max_team_members) {
                return response()->json(['message' => 'Aap ke plan ki team limit poori ho chuki hai.'], 422);
            }
        }

        $invitation = Invitation::create([
            'email'      => $data['email'],
            'role'       => $data['role'],
            'token'      => Str::random(64),
            'expires_at' => now()->addDays(7),
        ]);

        Mail::to($invitation->email)->queue(new InvitationMail(
            $actor->business?->name ?? 'Support team',
            $invitation->role,
            rtrim((string) config('services.frontend_url'), '/') . '/accept-invitation?token=' . $invitation->token,
            $invitation->expires_at->format('d M Y'),
        ));

        $response = [
            'message'    => 'Invitation ban gayi aur email queue mein daal di gayi hai.',
            'invitation' => $invitation->only(['id', 'email', 'role', 'expires_at']),
        ];

        // Token sirf development mein dikhta hai; production mein sirf email mein jata hai
        if (app()->environment(['local', 'testing'])) {
            $response['token'] = $invitation->token;
        }

        return response()->json($response, 201);
    }

    // Invite accept karke account banana (login ke baghair)
    public function accept(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token'    => ['required', 'string'],
            'name'     => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $invitation = Invitation::withoutGlobalScopes()
            ->where('token', $data['token'])
            ->whereNull('accepted_at')
            ->where('expires_at', '>', now())
            ->first();

        if (! $invitation) {
            return response()->json(['message' => 'Invitation galat ya expire ho chuki hai.'], 422);
        }

        if (User::where('email', $invitation->email)->exists()) {
            return response()->json(['message' => 'Ye email pehle se registered hai.'], 422);
        }

        $user = DB::transaction(function () use ($invitation, $data) {
            $user = User::create([
                'business_id' => $invitation->business_id,
                'name'        => $data['name'],
                'email'       => $invitation->email,
                'password'    => $data['password'],
            ]);

            $user->assignRole($invitation->role);
            $invitation->update(['accepted_at' => now()]);

            return $user;
        });

        return response()->json([
            'user'  => $user,
            'roles' => $user->getRoleNames(),
            'token' => $user->createToken('auth')->plainTextToken,
        ], 201);
    }

    // User activate / deactivate
    public function toggleActive(Request $request, int $id): JsonResponse
    {
        $target = User::where('business_id', $request->user()->business_id)->findOrFail($id);

        if ($target->id === $request->user()->id) {
            return response()->json(['message' => 'Apne aap ko deactivate nahi kar sakte.'], 422);
        }

        if ($target->hasRole('owner')) {
            return response()->json(['message' => 'Owner ko deactivate nahi kar sakte.'], 403);
        }

        // Manager sirf agent ko manage kar sakta hai
        if ($request->user()->hasRole('manager') && ! $target->hasRole('agent')) {
            return response()->json(['message' => 'Manager sirf agent manage kar sakta hai.'], 403);
        }

        $target->update(['is_active' => ! $target->is_active]);

        if (! $target->is_active) {
            $target->tokens()->delete(); // active sessions khatam
        }

        return response()->json(['id' => $target->id, 'is_active' => $target->is_active]);
    }
}