<?php

namespace App\Filament\Resources\Leads\Pages;

use App\Filament\Resources\Leads\LeadResource;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;

class ListLeads extends ListRecords
{
    protected static string $resource = LeadResource::class;

    /** Sentence case, like the navigation ("Demandes de campagne", not Filament's title case). */
    public function getTitle(): string|Htmlable
    {
        return __('Campaign requests');
    }
}
