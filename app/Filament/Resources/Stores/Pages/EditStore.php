<?php

namespace App\Filament\Resources\Stores\Pages;

use App\Actions\Stores\SaveStore;
use App\Filament\Resources\Stores\StoreResource;
use App\Models\PaymentMethod;
use App\Models\Store;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditStore extends EditRecord
{
    protected static string $resource = StoreResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    /**
     * Payment toggles come from the store's links; keys are never sent back to the browser.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var Store $store */
        $store = $this->getRecord();

        $data['payment_methods'] = PaymentMethod::query()->offered()->get()
            ->mapWithKeys(fn (PaymentMethod $method): array => [
                $method->gateway->value => ['is_enabled' => $store->paymentLink($method)?->is_enabled ?? false],
            ])
            ->all();

        return $data;
    }

    /** @param  array<string, mixed>  $data */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var User $user */
        $user = auth()->user();

        /** @var Store $record */
        return SaveStore::run($user, $data, $record);
    }
}
