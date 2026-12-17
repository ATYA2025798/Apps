<?php

namespace App\Http\Middleware;

use App\Models\CaseFile;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Owner portal: the token's owner must be a case (signed in with file number + access code). */
class EnsureOwner
{
    public function handle(Request $request, Closure $next): Response
    {
        $case = $request->user();
        if (! $case instanceof CaseFile || ! $case->tokenCan('owner')) {
            return response()->json(['message' => __('imar.errors.forbidden'), 'errors' => []], 403);
        }

        return $next($request);
    }
}
