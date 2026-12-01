<?php

namespace App\Http\Middleware;

use App\Enums\CampaignStatus;
use App\Models\Campaign;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * Finds the campaign of the address (/campagne/{slug}, /en/campaign/{slug})
 * and binds it for the request. Drafts and unknown addresses get a 404;
 * published campaigns always answer, with an info page when they aren't
 * selling (not started yet or ended).
 */
class ResolveStorefrontCampaign
{
    public function handle(Request $request, Closure $next): Response
    {
        $route = $request->route();
        $slug = (string) $route->parameter('campaignSlug');

        $campaign = Campaign::query()
            ->where('slug', $slug)
            ->whereNot('status', CampaignStatus::Draft)
            ->with(['organization', 'store'])
            ->first();

        abort_if($campaign === null, 404);

        app()->instance(Campaign::class, $campaign);
        URL::defaults(['campaignSlug' => $campaign->slug]);
        $route->forgetParameter('campaignSlug');

        return $next($request);
    }
}
