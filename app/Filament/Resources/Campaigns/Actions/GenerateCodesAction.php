<?php

namespace App\Filament\Resources\Campaigns\Actions;

use App\Actions\Campaigns\GenerateStudentCodes;
use App\Filament\Resources\Campaigns\Actions\Concerns\ReportsValidationErrors;
use App\Models\Campaign;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

/** Asks how many students take part and adds that many codes to the campaign. */
class GenerateCodesAction
{
    use ReportsValidationErrors;

    /** @param  (callable(): Campaign)|null  $campaign  the campaign when the action has no record (relation manager header) */
    public static function make(?callable $campaign = null): Action
    {
        $resolve = fn (?Campaign $record): Campaign => $record ?? $campaign();

        return Action::make('generateCodes')
            ->label(__('Generate codes'))
            ->icon(Heroicon::OutlinedQrCode)
            ->visible(fn (?Campaign $record): bool => auth()->user()->can('manageStudents', $resolve($record)) && ! $resolve($record)->trashed())
            ->modalHeading(__('Generate student codes'))
            ->modalDescription(fn (?Campaign $record): string => ($count = $resolve($record)->students()->count()) > 0
                ? trans_choice('The campaign already has :count code. The new ones are added to it.|The campaign already has :count codes. The new ones are added to them.', $count, ['count' => $count])
                : __('One code per student taking part, as the organization told you. You can add more later.'))
            ->modalSubmitActionLabel(__('Generate'))
            ->modalWidth('md')
            ->schema([
                TextInput::make('quantity')
                    ->label(__('How many codes?'))
                    ->integer()
                    ->minValue(1)
                    ->maxValue(GenerateStudentCodes::MAX_PER_BATCH)
                    ->required()
                    ->autofocus(),
            ])
            ->action(function (Action $action, ?Campaign $record, array $data) use ($resolve): void {
                /** @var User $user */
                $user = auth()->user();

                $codes = self::attempt($action, fn () => GenerateStudentCodes::run($user, $resolve($record), (int) $data['quantity']));

                Notification::make()
                    ->success()
                    ->title(trans_choice(':count code generated.|:count codes generated.', $codes->count(), ['count' => $codes->count()]))
                    ->send();
            });
    }
}
