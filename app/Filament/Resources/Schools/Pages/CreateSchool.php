<?php

namespace App\Filament\Resources\Schools\Pages;

use App\Actions\Schools\SaveSchool;
use App\Filament\Resources\Schools\SchoolResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateSchool extends CreateRecord
{
    protected static string $resource = SchoolResource::class;

    /** @param  array<string, mixed>  $data */
    protected function handleRecordCreation(array $data): Model
    {
        /** @var User $user */
        $user = auth()->user();

        return SaveSchool::run($user, $data);
    }
}
