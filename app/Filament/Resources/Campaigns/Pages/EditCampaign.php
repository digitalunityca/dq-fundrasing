<?php

namespace App\Filament\Resources\Campaigns\Pages;

use App\Actions\Campaigns\SaveCampaign;
use App\Filament\Resources\Campaigns\Actions\DuplicateCampaignAction;
use App\Filament\Resources\Campaigns\Actions\PublishCampaignAction;
use App\Filament\Resources\Campaigns\CampaignResource;
use App\Filament\Resources\Campaigns\Schemas\CampaignForm;
use App\Models\Campaign;
use App\Models\User;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;

class EditCampaign extends EditRecord
{
    protected static string $resource = CampaignResource::class;

    public function getSubheading(): string|Htmlable|null
    {
        /** @var Campaign $record */
        $record = $this->getRecord();

        return "{$record->organization?->name} · {$record->currentStatus()->getLabel()}";
    }

    protected function getHeaderActions(): array
    {
        return [
            PublishCampaignAction::make(),
            ActionGroup::make([
                DuplicateCampaignAction::make(),
                PublishCampaignAction::makeUnpublish(),
                DeleteAction::make()->authorizationTooltip(),
                RestoreAction::make(),
            ]),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var Campaign $record */
        $record = $this->getRecord();

        return CampaignForm::fillFrom($record) + $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        return CampaignForm::mergeDesigns($data);
    }

    /** @param  array<string, mixed>  $data */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var User $user */
        $user = auth()->user();

        /** @var Campaign $record */
        return SaveCampaign::run($user, $data, $record);
    }
}
