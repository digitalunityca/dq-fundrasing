<?php

namespace App\Filament\Resources\Campaigns\Actions\Concerns;

use Closure;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Validation\ValidationException;

trait ReportsValidationErrors
{
    /**
     * Runs a business action and shows what it refused as a notification,
     * keeping the modal open, instead of a raw error page.
     */
    protected static function attempt(Action $action, Closure $callback): mixed
    {
        try {
            return $callback();
        } catch (ValidationException $exception) {
            Notification::make()
                ->danger()
                ->title(collect($exception->errors())->flatten()->first())
                ->send();

            $action->halt();
        }

        return null;
    }
}
