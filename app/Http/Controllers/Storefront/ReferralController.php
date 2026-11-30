<?php

namespace App\Http\Controllers\Storefront;

use App\Actions\Storefront\RecordQrScan;
use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Support\Referral;
use Illuminate\Http\RedirectResponse;

/**
 * The link printed on a student's QR card: logs the scan, remembers the
 * student for the rest of the campaign (the last scan wins) and opens the
 * campaign page. An unknown code still opens the shop, just without credit.
 */
class ReferralController extends Controller
{
    public function __invoke(Campaign $campaign, string $code): RedirectResponse
    {
        $student = RecordQrScan::run($campaign, $code);
        $redirect = redirect()->route('storefront.home');

        return $student === null ? $redirect : $redirect->withCookie(Referral::cookieFor($campaign, $student));
    }
}
