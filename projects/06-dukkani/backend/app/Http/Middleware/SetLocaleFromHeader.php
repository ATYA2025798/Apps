<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** API messages in Arabic by default; English when the app sends Accept-Language: en. */
class SetLocaleFromHeader
{
    public function handle(Request $request, Closure $next): Response
    {
        $preferred = $request->getPreferredLanguage(['ar', 'en']);
        app()->setLocale($request->hasHeader('Accept-Language') && $preferred ? $preferred : 'ar');

        return $next($request);
    }
}
