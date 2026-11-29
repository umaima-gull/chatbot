<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use App\Models\Plan;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'business_name' => ['required', 'string', 'max:255'],
            'name'          => ['required', 'string', 'max:255'],
            'email'         => ['required', 'email', 'max:255', 'unique:users,email'],
            'password'      => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = DB::transaction(function () use ($data) {
            $business = Business::create([
                'name'          => $data['business_name'],
                'slug'          => Str::slug($data['business_name']) . '-' . Str::lower(Str::random(5)),
                'email'         => $data['email'],
                'status'        => 'trial',
                'trial_ends_at' => now()->addDays(14),
                'plan_id'       => Plan::where('slug', 'free-trial')->value('id'),
            ]);

            $user = User::create([
                'business_id' => $business->id,
                'name'        => $data['name'],
                'email'       => $data['email'],
                'password'    => $data['password'], // model khud hash karta hai
            ]);

            $user->assignRole('owner');

            return $user;
        });

        return response()->json([
            'user'  => $user->load('business'),
            'role'  => 'owner',
            'token' => $user->createToken('auth')->plainTextToken,
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Email ya password galat hai.'],
            ]);
        }

        if (! $user->is_active) {
            return response()->json(['message' => 'Aapka account deactivate hai.'], 403);
        }

        if ($user->business && $user->business->status === 'suspended') {
            return response()->json(['message' => 'Business account suspend hai.'], 403);
        }

        return response()->json([
            'user'  => $user->load('business'),
            'roles' => $user->getRoleNames(),
            'token' => $user->createToken('auth')->plainTextToken,
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load('business');

        return response()->json([
            'user'  => $user,
            'roles' => $user->getRoleNames(),
        ]);
    }

       public function logout(Request $request): JsonResponse
    {
        $user = $request->user();

        // Logout par agent khud ba khud offline
        $user->forceFill(['is_available' => false])->save();
        $user->currentAccessToken()->delete();

        return response()->json(['message' => 'Logout ho gaya.']);
    }
}