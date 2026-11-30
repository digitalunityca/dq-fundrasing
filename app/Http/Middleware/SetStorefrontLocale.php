<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Storefronts are in French unless the buyer switched to English; the
 * choice is kept in the session of that campaign's subdomain.
 */
class SetStorefrontLocale
{
    public const string SESSION_KEY = 'storefront_locale';

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->session()->get(self::SESSION_KEY);

        app()->setLocale(in_array($locale, config('platform.locales'), true) ? $locale : 'fr');

        return $next($request);
    }
}
