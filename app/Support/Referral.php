<?php

namespace App\Support;

use App\Models\Campaign;
use App\Models\Student;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Cookie;

/**
 * The referral cookie: the code of the student a buyer came through,
 * kept on the campaign's own subdomain until its sales end.
 */
class Referral
{
    public static function cookieFor(Campaign $campaign, Student $student): Cookie
    {
        $minutes = (int) max(1, now()->diffInMinutes($campaign->sale_ends_on->copy()->endOfDay()));

        return cookie(config('platform.referral.cookie'), $student->code, $minutes);
    }

    /** The student of this campaign whose link the buyer last followed, if any. */
    public static function studentFrom(Request $request, Campaign $campaign): ?Student
    {
        $code = $request->cookie(config('platform.referral.cookie'));

        if (! is_string($code) || $code === '') {
            return null;
        }

        return $campaign->students()->where('code', $code)->first();
    }
}
