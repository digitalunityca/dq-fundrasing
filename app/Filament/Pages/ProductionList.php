<?php

namespace App\Filament\Pages;

use App\Actions\Reports\BuildProductionList;
use App\Enums\Permission;
use App\Models\Store;
use App\Models\User;
use BackedEnum;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\ViewField;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * For a store and a pickup day: how many cakes to make per design, size and
 * flavour, and the orders to hand over at the counter. Printable as PDF.
 * Managers and Store staff, for their own stores.
 *
 * @property-read Schema $form
 */
class ProductionList extends Page
{
    protected string $view = 'filament.pages.production-list';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?int $navigationSort = 3;

    /** @var array{store_id?: int|string|null, pickup_date?: ?string} */
    public ?array $filters = [];

    public static function getNavigationGroup(): ?string
    {
        return __('Reports');
    }

    public static function getNavigationLabel(): string
    {
        return __('Production list');
    }

    public function getTitle(): string
    {
        return __('Production list');
    }

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can(Permission::ViewProductionList->value);
    }

    public function mount(): void
    {
        $store = $this->stores()->first();

        $this->form->fill([
            'store_id' => $store?->id,
            'pickup_date' => ($store ? BuildProductionList::nextPickupDate($store) : today())->toDateString(),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('filters')
            ->columns(['default' => 1, 'sm' => 2])
            ->components([
                Select::make('store_id')
                    ->label(__('Store'))
                    ->options(fn (): array => $this->stores()->pluck('name', 'id')->all())
                    ->selectablePlaceholder(false)
                    ->live(),
                ViewField::make('pickup_date')
                    ->label(__('Pickup date'))
                    ->view('filament.forms.pickup-calendar')
                    ->viewData(fn (): array => [
                        'storeId' => $this->selectedStore()?->id,
                        'pickupDays' => ($store = $this->selectedStore()) ? BuildProductionList::pickupDays($store) : [],
                    ])
                    ->live(),
            ]);
    }

    /** @return array<string, mixed>|null */
    public function getProductionList(): ?array
    {
        $store = $this->selectedStore();
        $date = filled($this->filters['pickup_date'] ?? null) ? Carbon::parse($this->filters['pickup_date']) : null;

        return $store && $date ? BuildProductionList::run($store, $date) : null;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('download_pdf')
                ->label(__('Download PDF'))
                ->icon(Heroicon::OutlinedPrinter)
                ->disabled(fn (): bool => $this->getProductionList() === null)
                ->action(function (): StreamedResponse {
                    $list = $this->getProductionList();
                    $pdf = Pdf::loadView('pdf.production-list', ['list' => $list])
                        ->setPaper('letter')
                        ->setOption('isFontSubsettingEnabled', true)
                        ->output();

                    return response()->streamDownload(fn () => print ($pdf), BuildProductionList::fileName($list['store'], $list['date']), ['Content-Type' => 'application/pdf']);
                }),
        ];
    }

    private function selectedStore(): ?Store
    {
        $storeId = $this->filters['store_id'] ?? null;

        return filled($storeId) ? $this->stores()->firstWhere('id', (int) $storeId) : null;
    }

    /** @return Collection<int, Store> */
    private function stores(): Collection
    {
        /** @var User $user */
        $user = auth()->user();

        return once(fn () => Store::query()->visibleTo($user)->orderBy('name')->get());
    }
}
