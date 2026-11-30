<?php

namespace App\Filament\Resources\Payouts\Pages;

use App\Actions\Payouts\SavePayout;
use App\Filament\Resources\Payouts\PayoutResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreatePayout extends CreateRecord
{
    protected static string $resource = PayoutResource::class;

    /** @param  array<string, mixed>  $data */
    protected function handleRecordCreation(array $data): Model
    {
        /** @var User $user */
        $user = auth()->user();

        return SavePayout::run($user, $data);
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
