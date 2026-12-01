<?php

namespace App\Actions\Campaigns;

use App\Models\Campaign;
use App\Models\Student;
use App\Support\QrCode;
use Illuminate\Support\Collection;
use Lorisleiva\Actions\Concerns\AsAction;
use RuntimeException;
use ZipArchive;

/**
 * Packs what the organization needs to hand out the codes into a ZIP: the
 * printable QR cards (PDF), the code list (CSV: code, short link, full
 * link) and one QR image per code named by the code (K7M2QP.png). Returns the path of a temporary file the
 * caller deletes once it is downloaded or sent. It can hold only some
 * of the codes, e.g. the ones selected in the codes table.
 */
class BuildQrArchive
{
    use AsAction;

    /** @param  list<int>|null  $studentIds  only these codes of the campaign; all of them when null */
    public function handle(Campaign $campaign, ?array $studentIds = null): string
    {
        $students = BuildQrCardsPdf::students($campaign, $studentIds);

        if ($students->isEmpty()) {
            throw new RuntimeException("Campaign {$campaign->getKey()} has no student codes.");
        }

        $path = tempnam(sys_get_temp_dir(), 'qr-archive-');
        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException("Unable to create the QR archive at {$path}.");
        }

        $zip->addFromString(BuildQrCardsPdf::fileName($campaign), BuildQrCardsPdf::run($campaign, $students->modelKeys()));
        $zip->addFromString(self::csvName($campaign), $this->csv($students));

        foreach ($students as $student) {
            $zip->addFromString("qr/{$student->code}.png", QrCode::png($student->referralUrl()));
            // PNGs are already compressed.
            $zip->setCompressionName("qr/{$student->code}.png", ZipArchive::CM_STORE);
        }

        $zip->close();

        return $path;
    }

    /** "codes-qr-ecole-laurier.zip" */
    public static function fileName(Campaign $campaign): string
    {
        return "codes-qr-{$campaign->slug}.zip";
    }

    private static function csvName(Campaign $campaign): string
    {
        return "codes-{$campaign->slug}.csv";
    }

    /** @param  Collection<int, Student>  $students */
    private function csv(Collection $students): string
    {
        $handle = fopen('php://temp', 'r+');
        // BOM so Excel opens the file as UTF-8.
        fwrite($handle, "\u{FEFF}");
        fputcsv($handle, [__('Code'), __('Short link'), __('Link')], escape: '');

        foreach ($students as $student) {
            fputcsv($handle, [$student->code, $student->shortLink(), $student->referralUrl()], escape: '');
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }
}
