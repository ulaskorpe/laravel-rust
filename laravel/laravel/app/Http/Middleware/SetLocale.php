<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = (string) $request->header('X-Locale', 'en');

        if (in_array($locale, ['en', 'tr'], true)) {
            app()->setLocale($locale);
        }

        return $next($request);
    }
}
