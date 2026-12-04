<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Orders\Tables\OrdersTable;
use App\Models\Order;
use BackedEnum;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/** One order, in folder tabs: Details (the infolist) and Transactions. */
class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    public function getTitle(): string|Htmlable
    {
        /** @var Order $record */
        $record = $this->getRecord();

        return __('Order :number', ['number' => $record->reference()]);
    }

    public function getSubheading(): string|Htmlable|null
    {
        /** @var Order $record */
        $record = $this->getRecord();

        return "{$record->customer->name()} · {$record->campaign?->organization?->name}";
    }

    public function hasCombinedRelationManagerTabsWithContent(): bool
    {
        return true;
    }

    public function getContentTabLabel(): ?string
    {
        return __('Details');
    }

    public function getContentTabIcon(): string|BackedEnum|Htmlable|null
    {
        return Heroicon::OutlinedShoppingBag;
    }

    protected function getHeaderActions(): array
    {
        return [
            OrdersTable::changeParticipantAction(),
            OrdersTable::refundAction(),
        ];
    }
}
