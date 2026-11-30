<?php

namespace App\Filament\Resources\Categories\Pages;

use App\Actions\Catalogue\SaveCategory;
use App\Filament\Resources\Categories\CategoryResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateCategory extends CreateRecord
{
    protected static string $resource = CategoryResource::class;

    /** @param  array<string, mixed>  $data */
    protected function handleRecordCreation(array $data): Model
    {
        /** @var User $user */
        $user = auth()->user();

        return SaveCategory::run($user, $data);
    }
}
