<?php

namespace App\Filament\Resources\Stores\Pages;

use App\Actions\Stores\SaveStore;
use App\Filament\Resources\Stores\StoreResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateStore extends CreateRecord
{
    protected static string $resource = StoreResource::class;

    /** @param  array<string, mixed>  $data */
    protected function handleRecordCreation(array $data): Model
    {
        /** @var User $user */
        $user = auth()->user();

        return SaveStore::run($user, $data);
    }
}
