<?php

namespace App\Filament\Resources\Campaigns\Actions;

use App\Actions\Campaigns\PublishCampaign;
use App\Actions\Campaigns\UnpublishCampaign;
use App\Enums\CampaignStatus;
use App\Filament\Resources\Campaigns\Actions\Concerns\ReportsValidationErrors;
use App\Models\Campaign;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

class PublishCampaignAction
{
    use ReportsValidationErrors;

    public static function make(): Action
    {
        return Action::make('publish')
            ->label(__('Publish'))
            ->icon(Heroicon::OutlinedRocketLaunch)
            ->authorize('update')
            ->visible(fn (Campaign $record): bool => $record->isDraft() && ! $record->trashed())
            ->requiresConfirmation()
            ->modalHeading(__('Publish this campaign?'))
            ->modalDescription(fn (Campaign $record): string => __('The shop goes live at :url (an info page until sales open). The school and subdomain will be locked.', ['url' => $record->host()]))
            ->modalSubmitActionLabel(__('Publish'))
            ->action(function (Action $action, Campaign $record): void {
                /** @var User $user */
                $user = auth()->user();

                self::attempt($action, fn (): Campaign => PublishCampaign::run($user, $record));

                Notification::make()->success()->title(__('Campaign published.'))->send();
            });
    }

    public static function makeUnpublish(): Action
    {
        return Action::make('unpublish')
            ->label(__('Back to draft'))
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('gray')
            ->authorize('update')
            ->visible(fn (Campaign $record): bool => $record->currentStatus() === CampaignStatus::Scheduled && ! $record->trashed())
            ->requiresConfirmation()
            ->modalHeading(__('Take this campaign back to draft?'))
            ->modalDescription(__('The shop goes offline until you publish it again.'))
            ->action(function (Action $action, Campaign $record): void {
                /** @var User $user */
                $user = auth()->user();

                self::attempt($action, fn (): Campaign => UnpublishCampaign::run($user, $record));

                Notification::make()->success()->title(__('Campaign back to draft.'))->send();
            });
    }
}
