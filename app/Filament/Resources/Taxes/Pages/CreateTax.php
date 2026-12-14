<?php

namespace App\Filament\Resources\Taxes\Pages;

use App\Actions\Taxes\SaveTax;
use App\Filament\Resources\Taxes\TaxResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateTax extends CreateRecord
{
    protected static string $resource = TaxResource::class;

    /** @param  array<string, mixed>  $data */
    protected function handleRecordCreation(array $data): Model
    {
        /** @var User $user */
        $user = auth()->user();

        return SaveTax::run($user, $data);
    }
}
