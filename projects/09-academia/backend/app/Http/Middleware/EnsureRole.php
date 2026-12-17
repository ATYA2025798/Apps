<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Usage: ->middleware('role:agent') — also rejects disabled accounts. */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        if (! $user || ! $user->is_active || ! $user->hasAnyRole($roles)) {
            return response()->json(['message' => __('This action is unauthorized.'), 'errors' => []], 403);
        }

        return $next($request);
    }
}
