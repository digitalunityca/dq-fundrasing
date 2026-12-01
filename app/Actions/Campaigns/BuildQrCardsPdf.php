<?php

namespace App\Actions\Campaigns;

use App\Models\Campaign;
use App\Models\Student;
use App\Support\QrCode;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Collection;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Printable QR cards for a campaign's student codes: one card per code with
 * its QR, the code and the short link, 8 cards per US Letter page with
 * dashed lines to cut along. Returns the PDF bytes.
 */
class BuildQrCardsPdf
{
    use AsAction;

    /** @param  list<int>|null  $studentIds  only these codes of the campaign; all of them when null */
    public function handle(Campaign $campaign, ?array $studentIds = null): string
    {
        $campaign->loadMissing('organization');
        $students = self::students($campaign, $studentIds);

        $qrCodes = $students->mapWithKeys(fn ($student): array => [
            $student->code => base64_encode(QrCode::png($student->referralUrl(), scale: 8)),
        ])->all();

        return Pdf::loadView('pdf.qr-cards', [
            'campaign' => $campaign,
            'students' => $students,
            'qrCodes' => $qrCodes,
        ])->setPaper('letter')->setOption('isFontSubsettingEnabled', true)->output();
    }

    /**
     * The campaign's codes in generation order, or only the given ones.
     *
     * @param  list<int>|null  $studentIds
     * @return Collection<int, Student>
     */
    public static function students(Campaign $campaign, ?array $studentIds = null): Collection
    {
        return $campaign->students()
            ->when($studentIds !== null, fn ($query) => $query->whereKey($studentIds))
            ->orderBy('id')
            ->get()
            ->each->setRelation('campaign', $campaign);
    }

    /** "cartes-qr-ecole-laurier.pdf" */
    public static function fileName(Campaign $campaign): string
    {
        return "cartes-qr-{$campaign->slug}.pdf";
    }
}
