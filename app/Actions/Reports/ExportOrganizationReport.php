<?php

namespace App\Actions\Reports;

use App\Models\Campaign;
use App\Support\Money;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Traits\Localizable;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The organization report as a file to send to the organization: a PDF to read, or a
 * CSV of the sales per student code to open in a spreadsheet. Written in
 * French, the organizations' language.
 */
class ExportOrganizationReport
{
    use AsAction, Localizable;

    public function handle(Campaign $campaign, string $format = 'pdf'): string
    {
        return $this->withLocale('fr', fn (): string => $format === 'csv' ? $this->csv($campaign) : $this->pdf($campaign));
    }

    /** "rapport-ecole-laurier-printemps-2027.pdf" */
    public static function fileName(Campaign $campaign, string $format = 'pdf'): string
    {
        return "rapport-{$campaign->slug}.{$format}";
    }

    private function pdf(Campaign $campaign): string
    {
        return Pdf::loadView('pdf.organization-report', ['report' => BuildOrganizationReport::run($campaign)])
            ->setPaper('letter')
            ->setOption('isFontSubsettingEnabled', true)
            ->output();
    }

    private function csv(Campaign $campaign): string
    {
        $report = BuildOrganizationReport::run($campaign);
        $amount = fn (int $cents): string => Money::toDollars($cents, 'fr');

        $handle = fopen('php://temp', 'r+');
        // UTF-8 BOM so Excel shows accents correctly; semicolons since amounts use a decimal comma.
        fwrite($handle, "\u{FEFF}");
        fputcsv($handle, [__('Student code'), __('Orders'), __('Sales before tax ($)'), __('Earned ($)')], ';', escape: '');

        foreach ($report['students'] as $row) {
            fputcsv($handle, [$row['code'], $row['orders_count'], $amount($row['sales_cents']), $amount($row['earned_cents'])], ';', escape: '');
        }

        $noReference = $report['no_reference'];
        fputcsv($handle, [__('No student code'), $noReference['orders_count'], $amount($noReference['sales_cents']), $amount($noReference['earned_cents'])], ';', escape: '');
        fputcsv($handle, [__('Total'), $report['orders_count'], $amount($report['sales_cents']), $amount($report['earned_cents'])], ';', escape: '');

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }
}
