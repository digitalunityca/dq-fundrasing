<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\CampaignStatus;
use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\Category;
use Illuminate\Contracts\View\View;

/**
 * The public home: one card per campaign selling today, the soonest to
 * end first. Scheduled and ended campaigns are not listed (an ended one
 * stays reachable by its own link). The hero shows the catalogue's
 * category photos.
 */
class HomeController extends Controller
{
    public function __invoke(): View
    {
        $campaigns = Campaign::query()
            ->whereCurrentStatus(CampaignStatus::Open)
            ->with(['organization.media', 'media'])
            ->orderBy('sale_ends_on')
            ->orderBy('name')
            ->get();

        $heroPhotos = Category::query()
            ->active()
            ->whereHas('media', fn ($query) => $query->where('collection_name', 'image'))
            ->with('media')
            ->orderBy('position')
            ->limit(3)
            ->get()
            ->map(fn (Category $category): array => [
                'url' => $category->getFirstMediaUrl('image'),
                'alt' => $category->localized('name'),
            ]);

        return view('storefront.home', ['campaigns' => $campaigns, 'heroPhotos' => $heroPhotos]);
    }
}
