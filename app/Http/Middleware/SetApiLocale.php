<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The API has no session, so the language comes from the Accept-Language
 * header (SPEC §6: "Accept-Language: ar returns Arabic messages"). Without
 * a supported language in the header the default (en) is used.
 */
class SetApiLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $supported = array_keys(config('bloodbank.locales'));

        $locale = $request->hasHeader('Accept-Language')
            ? $request->getPreferredLanguage($supported)
            : config('app.locale');

        app()->setLocale($locale);
        Carbon::setLocale($locale);

        return $next($request);
    }
}
