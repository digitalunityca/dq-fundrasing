<?php

namespace App\Filament\Resources\Flavours\Pages;

use App\Actions\Catalogue\SaveFlavour;
use App\Filament\Resources\Flavours\FlavourResource;
use App\Models\Flavour;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditFlavour extends EditRecord
{
    protected static string $resource = FlavourResource::class;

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

        /** @var Flavour $record */
        return SaveFlavour::run($user, $data, $record);
    }
}
