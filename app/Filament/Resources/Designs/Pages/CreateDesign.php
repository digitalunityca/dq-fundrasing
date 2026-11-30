<?php

namespace App\Filament\Resources\Designs\Pages;

use App\Actions\Catalogue\SaveDesign;
use App\Filament\Resources\Designs\DesignResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateDesign extends CreateRecord
{
    protected static string $resource = DesignResource::class;

    /** @param  array<string, mixed>  $data */
    protected function handleRecordCreation(array $data): Model
    {
        /** @var User $user */
        $user = auth()->user();

        return SaveDesign::run($user, $data);
    }
}
