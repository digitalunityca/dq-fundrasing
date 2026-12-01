<?php

namespace App\Filament\Resources\Leads\Pages;

use App\Filament\Resources\Leads\LeadResource;
use App\Filament\Resources\Leads\Tables\LeadsTable;
use App\Models\Lead;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Contracts\Support\Htmlable;

class ViewLead extends ViewRecord
{
    protected static string $resource = LeadResource::class;

    public function getTitle(): string|Htmlable
    {
        /** @var Lead $record */
        $record = $this->getRecord();

        return $record->organization_name;
    }

    public function getSubheading(): string|Htmlable|null
    {
        /** @var Lead $record */
        $record = $this->getRecord();

        return "{$record->group_type->getLabel()} · {$record->city}";
    }

    protected function getHeaderActions(): array
    {
        return [
            LeadsTable::convertAction(),
            LeadsTable::changeStatusAction(),
            LeadsTable::notesAction(),
            ActionGroup::make([
                DeleteAction::make(),
                RestoreAction::make(),
            ]),
        ];
    }
}
