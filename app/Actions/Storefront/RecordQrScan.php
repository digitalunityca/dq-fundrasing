<?php

namespace App\Actions\Storefront;

use App\Models\Campaign;
use App\Models\QrScan;
use App\Models\Student;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Logs a visit through a student's referral link (QR or typed short link)
 * and returns the student, or null when the code isn't one of the campaign's.
 */
class RecordQrScan
{
    use AsAction;

    public function handle(Campaign $campaign, string $code): ?Student
    {
        $student = $campaign->students()->where('code', mb_strtoupper(trim($code)))->first();

        if ($student === null) {
            return null;
        }

        QrScan::create([
            'campaign_id' => $campaign->id,
            'student_id' => $student->id,
            'scanned_at' => now(),
        ]);

        return $student;
    }
}
