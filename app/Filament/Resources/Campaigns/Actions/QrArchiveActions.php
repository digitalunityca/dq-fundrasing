<?php

namespace App\Filament\Resources\Campaigns\Actions;

use App\Actions\Campaigns\BuildQrArchive;
use App\Actions\Campaigns\BuildQrCardsPdf;
use App\Actions\Campaigns\SendQrArchiveToOrganization;
use App\Filament\Resources\Campaigns\Actions\Concerns\ReportsValidationErrors;
use App\Models\Campaign;
use App\Models\Student;
use App\Models\User;
use App\Support\QrCode;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The QR archive (printable cards, code list, one PNG per code) of a
 * campaign: for all its codes or the selected ones, downloaded or emailed
 * to the organization; and one code's QR on its own.
 */
class QrArchiveActions
{
    use ReportsValidationErrors;

    /** @param  callable(): Campaign  $campaign */
    public static function download(callable $campaign): Action
    {
        return Action::make('downloadQrArchive')
            ->label(__('Download all'))
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->color('gray')
            ->visible(fn (): bool => self::canManage($campaign()) && $campaign()->students()->exists())
            ->action(fn (): BinaryFileResponse => self::zipResponse($campaign()));
    }

    /** @param  callable(): Campaign  $campaign */
    public static function downloadSelection(callable $campaign): BulkAction
    {
        return BulkAction::make('downloadSelectedQrArchive')
            ->label(__('Download selection'))
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->color('gray')
            ->visible(fn (): bool => self::canManage($campaign()))
            ->accessSelectedRecords()
            ->deselectRecordsAfterCompletion()
            ->action(fn (Collection $records): BinaryFileResponse => self::zipResponse($campaign(), $records->modelKeys()));
    }

    /** @param  callable(): Campaign  $campaign */
    public static function send(callable $campaign): Action
    {
        return self::configureSend(Action::make('sendQrArchive'), $campaign)
            ->label(__('Send all'))
            ->visible(fn (): bool => self::canManage($campaign()) && $campaign()->students()->exists());
    }

    /** @param  callable(): Campaign  $campaign */
    public static function sendSelection(callable $campaign): BulkAction
    {
        return self::configureSend(BulkAction::make('sendSelectedQrArchive'), $campaign)
            ->label(__('Send selection'))
            ->visible(fn (): bool => self::canManage($campaign()))
            ->accessSelectedRecords()
            ->deselectRecordsAfterCompletion();
    }

    /** One code's QR in a modal, with its PNG and its printable card. */
    public static function view(): Action
    {
        return Action::make('viewQr')
            ->label(__('View QR'))
            ->icon(Heroicon::OutlinedQrCode)
            ->color('gray')
            ->modalHeading(fn (Student $record): string => __('Code :code', ['code' => $record->code]))
            ->modalWidth('sm')
            ->modalContent(fn (Student $record) => view('filament.admin.student-qr', [
                'student' => $record,
                'qrCode' => base64_encode(QrCode::png($record->referralUrl())),
            ]))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel(__('Close'))
            ->extraModalFooterActions(fn (Student $record): array => [
                Action::make('downloadQrPng')
                    ->label(__('PNG'))
                    ->icon(Heroicon::OutlinedPhoto)
                    ->color('gray')
                    ->action(fn (): StreamedResponse => response()->streamDownload(
                        function () use ($record): void {
                            echo QrCode::png($record->referralUrl());
                        },
                        "{$record->code}.png",
                        ['Content-Type' => 'image/png'],
                    )),
                Action::make('downloadQrCard')
                    ->label(__('PDF card'))
                    ->icon(Heroicon::OutlinedDocumentArrowDown)
                    ->color('gray')
                    ->action(fn (): StreamedResponse => response()->streamDownload(
                        function () use ($record): void {
                            echo BuildQrCardsPdf::run($record->campaign, [$record->getKey()]);
                        },
                        "carte-qr-{$record->code}.pdf",
                        ['Content-Type' => 'application/pdf'],
                    )),
            ]);
    }

    /**
     * @template TAction of Action
     *
     * @param  TAction  $action
     * @param  callable(): Campaign  $campaign
     * @return TAction
     */
    private static function configureSend(Action $action, callable $campaign): Action
    {
        return $action
            ->icon(Heroicon::OutlinedPaperAirplane)
            ->color('gray')
            ->requiresConfirmation()
            ->modalIcon(Heroicon::OutlinedPaperAirplane)
            ->modalHeading(__('Send the QR archive to the organization?'))
            ->modalDescription(function () use ($campaign): string {
                $organization = $campaign()->organization;

                return filled($organization?->contact_email)
                    ? __('The printable QR cards, the code list and the QR images go to :email (:organization), with the store\'s email as reply address.', ['email' => $organization->contact_email, 'organization' => $organization->name])
                    : __('The organization has no contact email. Add one on the organization first.');
            })
            ->modalSubmitActionLabel(__('Send'))
            ->action(function (Action $action) use ($campaign): void {
                /** @var User $user */
                $user = auth()->user();
                $studentIds = $action instanceof BulkAction ? $action->getSelectedRecords()->modelKeys() : null;

                $email = self::attempt($action, fn (): string => SendQrArchiveToOrganization::run($user, $campaign(), $studentIds));

                Notification::make()
                    ->success()
                    ->title(__('QR archive on its way to :email.', ['email' => $email]))
                    ->send();
            });
    }

    /** @param  list<int>|null  $studentIds */
    private static function zipResponse(Campaign $campaign, ?array $studentIds = null): BinaryFileResponse
    {
        return response()
            ->download(BuildQrArchive::run($campaign, $studentIds), BuildQrArchive::fileName($campaign), ['Content-Type' => 'application/zip'])
            ->deleteFileAfterSend();
    }

    private static function canManage(Campaign $campaign): bool
    {
        return (bool) auth()->user()?->can('manageStudents', $campaign) && ! $campaign->trashed();
    }
}
