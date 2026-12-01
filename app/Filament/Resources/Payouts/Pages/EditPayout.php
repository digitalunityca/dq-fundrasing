<?php

namespace App\Filament\Resources\Payouts\Pages;

use App\Actions\Payouts\SavePayout;
use App\Filament\Resources\Payouts\PayoutResource;
use App\Filament\Resources\Payouts\Schemas\PayoutForm;
use App\Models\Payout;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;

class EditPayout extends EditRecord
{
    protected static string $resource = PayoutResource::class;

    public function getSubheading(): string|Htmlable|null
    {
        /** @var Payout $record */
        $record = $this->getRecord();

        return "{$record->organization?->name} · {$record->campaign?->name}";
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var Payout $record */
        $record = $this->getRecord();

        return PayoutForm::fillFrom($record) + $data;
    }

    /** @param  array<string, mixed>  $data */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var User $user */
        $user = auth()->user();

        /** @var Payout $record */
        return SavePayout::run($user, $data, $record);
    }
}
