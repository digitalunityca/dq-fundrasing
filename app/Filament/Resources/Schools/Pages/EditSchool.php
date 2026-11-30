<?php

namespace App\Filament\Resources\Schools\Pages;

use App\Actions\Schools\SaveSchool;
use App\Filament\Resources\Schools\SchoolResource;
use App\Models\School;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditSchool extends EditRecord
{
    protected static string $resource = SchoolResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    /** @param  array<string, mixed>  $data */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var User $user */
        $user = auth()->user();

        /** @var School $record */
        return SaveSchool::run($user, $data, $record);
    }
}
