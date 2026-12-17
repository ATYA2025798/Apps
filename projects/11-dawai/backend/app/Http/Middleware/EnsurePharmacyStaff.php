<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Pharmacy endpoints need an account attached to an active pharmacy. */
class EnsurePharmacyStaff
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || ! $user->isStaff() || ! $user->pharmacy?->is_active) {
            return response()->json(['message' => __('dawai.errors.no_pharmacy'), 'errors' => []], 403);
        }

        return $next($request);
    }
}
