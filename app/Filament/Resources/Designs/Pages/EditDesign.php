<?php

namespace App\Filament\Resources\Designs\Pages;

use App\Actions\Catalogue\SaveDesign;
use App\Filament\Resources\Designs\DesignResource;
use App\Models\Design;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditDesign extends EditRecord
{
    protected static string $resource = DesignResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            RestoreAction::make()->authorizationTooltip(),
        ];
    }

    /** @param  array<string, mixed>  $data */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var User $user */
        $user = auth()->user();

        /** @var Design $record */
        return SaveDesign::run($user, $data, $record);
    }
}
