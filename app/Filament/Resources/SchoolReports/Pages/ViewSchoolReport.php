<?php

namespace App\Filament\Resources\SchoolReports\Pages;

use App\Actions\Reports\ExportSchoolReport;
use App\Filament\Resources\SchoolReports\SchoolReportResource;
use App\Models\Campaign;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Livewire\Attributes\On;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ViewSchoolReport extends ViewRecord
{
    protected static string $resource = SchoolReportResource::class;

    public function getTitle(): string|Htmlable
    {
        /** @var Campaign $record */
        $record = $this->getRecord();

        return $record->name;
    }

    public function getSubheading(): string|Htmlable|null
    {
        /** @var Campaign $record */
        $record = $this->getRecord();

        return "{$record->school?->name} · {$record->currentStatus()->getLabel()}";
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->downloadAction('pdf', __('Download PDF'), Heroicon::OutlinedDocumentArrowDown),
            $this->downloadAction('csv', __('Download CSV'), Heroicon::OutlinedTableCells)->color('gray'),
        ];
    }

    /** Payouts recorded on this page change the totals at the top. */
    #[On('payouts-changed')]
    public function refreshTotals(): void
    {
        $this->record = SchoolReportResource::getEloquentQuery()->findOrFail($this->getRecord()->getKey());
    }

    private function downloadAction(string $format, string $label, Heroicon $icon): Action
    {
        return Action::make("download_{$format}")
            ->label($label)
            ->icon($icon)
            ->action(function () use ($format): StreamedResponse {
                /** @var Campaign $record */
                $record = $this->getRecord();
                $content = ExportSchoolReport::run($record, $format);

                return response()->streamDownload(fn () => print ($content), ExportSchoolReport::fileName($record, $format), [
                    'Content-Type' => $format === 'csv' ? 'text/csv; charset=UTF-8' : 'application/pdf',
                ]);
            });
    }
}
