<?php

namespace App\Filament\Resources\Campaigns\Actions;

use App\Actions\Campaigns\BuildQrArchive;
use App\Actions\Campaigns\SendQrArchiveToSchool;
use App\Filament\Resources\Campaigns\Actions\Concerns\ReportsValidationErrors;
use App\Models\Campaign;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Download the QR archive, or email it to the school. */
class QrArchiveActions
{
    use ReportsValidationErrors;

    /** @param  callable(): Campaign  $campaign */
    public static function download(callable $campaign): Action
    {
        return Action::make('downloadQrArchive')
            ->label(__('Download QR archive'))
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->color('gray')
            ->visible(fn (): bool => self::canManage($campaign()) && $campaign()->students()->exists())
            ->action(function () use ($campaign): BinaryFileResponse {
                $record = $campaign();

                return response()
                    ->download(BuildQrArchive::run($record), BuildQrArchive::fileName($record), ['Content-Type' => 'application/zip'])
                    ->deleteFileAfterSend();
            });
    }

    /** @param  callable(): Campaign  $campaign */
    public static function send(callable $campaign): Action
    {
        return Action::make('sendQrArchive')
            ->label(__('Send to school'))
            ->icon(Heroicon::OutlinedPaperAirplane)
            ->color('gray')
            ->visible(fn (): bool => self::canManage($campaign()) && $campaign()->students()->exists())
            ->requiresConfirmation()
            ->modalIcon(Heroicon::OutlinedPaperAirplane)
            ->modalHeading(__('Send the QR archive to the school?'))
            ->modalDescription(function () use ($campaign): string {
                $school = $campaign()->school;

                return filled($school?->contact_email)
                    ? __('The printable QR cards, the code list and the QR images go to :email (:school), with the store\'s email as reply address.', ['email' => $school->contact_email, 'school' => $school->name])
                    : __('The school has no contact email. Add one on the school first.');
            })
            ->modalSubmitActionLabel(__('Send'))
            ->action(function (Action $action) use ($campaign): void {
                /** @var User $user */
                $user = auth()->user();

                $email = self::attempt($action, fn (): string => SendQrArchiveToSchool::run($user, $campaign()));

                Notification::make()
                    ->success()
                    ->title(__('QR archive on its way to :email.', ['email' => $email]))
                    ->send();
            });
    }

    private static function canManage(Campaign $campaign): bool
    {
        return (bool) auth()->user()?->can('manageStudents', $campaign) && ! $campaign->trashed();
    }
}
