<?php

namespace App\Http\Middleware;

use App\Models\Campaign;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * Finds the campaign of the address (/campagne/{slug}, /en/campaign/{slug})
 * and binds it for the request. Unknown addresses get a 404; every other
 * campaign answers, with an info page when it isn't selling (draft, not
 * started yet or ended).
 */
class ResolveStorefrontCampaign
{
    public function handle(Request $request, Closure $next): Response
    {
        $route = $request->route();
        $slug = (string) $route->parameter('campaignSlug');

        $campaign = Campaign::query()
            ->where('slug', $slug)
            ->with(['organization', 'store'])
            ->first();

        abort_if($campaign === null, 404);

        app()->instance(Campaign::class, $campaign);
        URL::defaults(['campaignSlug' => $campaign->slug]);
        $route->forgetParameter('campaignSlug');

        return $next($request);
    }
}
