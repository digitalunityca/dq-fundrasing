<?php

namespace App\Actions\Campaigns;

use App\Models\Campaign;
use App\Support\QrCode;
use Barryvdh\DomPDF\Facade\Pdf;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Printable QR cards for a campaign's student codes: one card per code with
 * its QR, the code and the short link, 8 cards per US Letter page with
 * dashed lines to cut along. Returns the PDF bytes.
 */
class BuildQrCardsPdf
{
    use AsAction;

    public function handle(Campaign $campaign): string
    {
        $campaign->loadMissing('school');
        $students = $campaign->students()->orderBy('id')->get()->each->setRelation('campaign', $campaign);

        $qrCodes = $students->mapWithKeys(fn ($student): array => [
            $student->code => base64_encode(QrCode::png($student->referralUrl(), scale: 8)),
        ])->all();

        return Pdf::loadView('pdf.qr-cards', [
            'campaign' => $campaign,
            'students' => $students,
            'qrCodes' => $qrCodes,
        ])->setPaper('letter')->setOption('isFontSubsettingEnabled', true)->output();
    }

    /** "cartes-qr-ecole-laurier.pdf" */
    public static function fileName(Campaign $campaign): string
    {
        return "cartes-qr-{$campaign->slug}.pdf";
    }
}
