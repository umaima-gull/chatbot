<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureBusinessActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Super Admin ka business nahi hota, usay rokna nahi
        if ($user && $user->business_id) {
            $business = $user->business;

            if (! $business || ! $business->hasAccess()) {
                return response()->json([
                    'message' => 'Aap ke business ka trial ya subscription khatam ya suspend hai. Barae meherbani sales se rabta karein.',
                    'status'  => $business?->status,
                ], 402);
            }
        }

        return $next($request);
    }
}