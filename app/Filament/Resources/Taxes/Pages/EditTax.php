<?php

namespace App\Filament\Resources\Taxes\Pages;

use App\Actions\Taxes\SaveTax;
use App\Filament\Resources\Taxes\TaxResource;
use App\Models\Tax;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditTax extends EditRecord
{
    protected static string $resource = TaxResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->modalDescription(__('Categories stop carrying this tax on new orders. Orders already placed keep it.')),
            RestoreAction::make(),
        ];
    }

    /**
     * Shows the rate as typed: "9,975" in French, "5" rather than "5.000".
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var Tax $record */
        $record = $this->getRecord();
        $data['rate'] = trim(str_replace(['%', "\u{00A0}"], '', $record->rateLabel()));

        return $data;
    }

    /** @param  array<string, mixed>  $data */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var User $user */
        $user = auth()->user();

        /** @var Tax $record */
        return SaveTax::run($user, $data, $record);
    }
}
