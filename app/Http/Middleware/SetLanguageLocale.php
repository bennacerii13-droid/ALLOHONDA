<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLanguageLocale
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->cookie('allo_honda_locale', config('app.locale'));

        App::setLocale(in_array($locale, ['en', 'fr', 'ar'], true) ? $locale : 'en');

        return $next($request);
    }
}
