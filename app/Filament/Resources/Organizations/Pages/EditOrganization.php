<?php

namespace App\Filament\Resources\Organizations\Pages;

use App\Actions\Organizations\SaveOrganization;
use App\Filament\Resources\Leads\LeadResource;
use App\Filament\Resources\Organizations\OrganizationResource;
use App\Models\Organization;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;

class EditOrganization extends EditRecord
{
    protected static string $resource = OrganizationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            self::sourceLeadAction(),
            DeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    /** Back to the campaign request this organization was created from, when there is one. */
    private static function sourceLeadAction(): Action
    {
        return Action::make('sourceLead')
            ->label(__('Original request'))
            ->icon(Heroicon::OutlinedInboxArrowDown)
            ->color('gray')
            ->visible(fn (Organization $record): bool => $record->sourceLead !== null && auth()->user()->can('view', $record->sourceLead))
            ->url(fn (Organization $record): string => LeadResource::getUrl('view', ['record' => $record->sourceLead]));
    }

    /** @param  array<string, mixed>  $data */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var User $user */
        $user = auth()->user();

        /** @var Organization $record */
        return SaveOrganization::run($user, $data, $record);
    }
}
