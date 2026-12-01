<?php

namespace App\Http\Middleware;

use App\Support\Storefront;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** The public site's language comes from its URL: French at the root, English under /en. */
class SetStorefrontLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        app()->setLocale(Storefront::localeOf($request->route()?->getName()) ?? Storefront::DEFAULT_LOCALE);

        return $next($request);
    }
}
