<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Picks the interface language for the request: the language chosen in this
 * session, else the logged-in user's saved language, else the default (en).
 * Dates (Carbon) follow the same language.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $supported = array_keys(config('bloodbank.locales'));

        $locale = collect([
            $request->session()->get('locale'),
            $request->user()?->locale,
        ])->first(fn (?string $candidate) => in_array($candidate, $supported, true))
            ?? config('app.locale');

        app()->setLocale($locale);
        Carbon::setLocale($locale);

        return $next($request);
    }
}
