<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PresenceController extends Controller
{
    // Online / offline karna
    public function update(Request $request): JsonResponse
    {
        $data = $request->validate(['available' => ['required', 'boolean']]);

        $user = $request->user();
        $user->forceFill([
            'is_available' => $data['available'],
            'last_seen_at' => now(),
        ])->save();

        return response()->json(['is_available' => $user->is_available, 'online' => $user->online]);
    }

    // Dashboard har 1 se 2 minute mein ye bulayega, warna 5 minute baad offline ginega
    public function heartbeat(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->forceFill(['last_seen_at' => now()])->save();

        return response()->json(['online' => $user->online]);
    }
}