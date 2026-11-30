<?php

namespace App\Filament\Resources\Flavours\Pages;

use App\Actions\Catalogue\SaveFlavour;
use App\Filament\Resources\Flavours\FlavourResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateFlavour extends CreateRecord
{
    protected static string $resource = FlavourResource::class;

    /** @param  array<string, mixed>  $data */
    protected function handleRecordCreation(array $data): Model
    {
        /** @var User $user */
        $user = auth()->user();

        return SaveFlavour::run($user, $data);
    }
}
