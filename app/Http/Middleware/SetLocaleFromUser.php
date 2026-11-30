<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Shows the admin panel in the signed-in user's own language.
 */
class SetLocaleFromUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && $user->locale !== null) {
            app()->setLocale($user->locale->value);
        }

        return $next($request);
    }
}
