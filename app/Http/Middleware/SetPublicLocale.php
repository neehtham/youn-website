<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetPublicLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $previous = app()->getLocale();
        app()->setLocale($request->route('locale') ?? 'en');

        try {
            return $next($request);
        } finally {
            app()->setLocale($previous);
        }
    }
}
