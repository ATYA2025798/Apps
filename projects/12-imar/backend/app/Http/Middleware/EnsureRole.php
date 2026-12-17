<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Usage: ->middleware('role:engineer') — staff/engineer tokens only; also rejects disabled accounts and owner tokens. */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        if (! $user instanceof User || ! $user->is_active || ! $user->hasAnyRole($roles)) {
            return response()->json(['message' => __('imar.errors.forbidden'), 'errors' => []], 403);
        }

        return $next($request);
    }
}
