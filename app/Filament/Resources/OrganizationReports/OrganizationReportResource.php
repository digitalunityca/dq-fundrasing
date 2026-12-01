<?php

namespace App\Filament\Resources\OrganizationReports;

use App\Enums\CampaignStatus;
use App\Enums\Permission;
use App\Filament\Resources\OrganizationReports\Pages\ListOrganizationReports;
use App\Filament\Resources\OrganizationReports\Pages\ViewOrganizationReport;
use App\Filament\Resources\OrganizationReports\RelationManagers\ParticipantSalesRelationManager;
use App\Filament\Resources\OrganizationReports\RelationManagers\PayoutsRelationManager;
use App\Filament\Resources\OrganizationReports\Schemas\OrganizationReportInfolist;
use App\Filament\Resources\OrganizationReports\Tables\OrganizationReportsTable;
use App\Models\Campaign;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Read-only view of published campaigns as organization reports: sales, the
 * organization's share and what is still owed. Needs "View reports"; payouts
 * are recorded from the report with "Manage organization payouts".
 */
class OrganizationReportResource extends Resource
{
    protected static ?string $model = Campaign::class;

    protected static ?string $slug = 'organization-reports';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    /** The plural label is already written as a title ("Rapports aux organismes"). */
    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?int $navigationSort = 1;

    protected static bool $isGloballySearchable = false;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationGroup(): ?string
    {
        return __('Reports');
    }

    public static function getNavigationLabel(): string
    {
        return __('Organization reports');
    }

    public static function getModelLabel(): string
    {
        return __('organization report');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Organization reports');
    }

    public static function canViewAny(): bool
    {
        return (bool) auth()->user()?->can(Permission::ViewReports->value);
    }

    public static function canView(Model $record): bool
    {
        /** @var User|null $user */
        $user = auth()->user();

        /** @var Campaign $record */
        return (bool) $user?->can(Permission::ViewReports->value) && $user->canAccessStore($record->store_id);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return OrganizationReportInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return OrganizationReportsTable::configure($table);
    }

    /** Published campaigns of the user's stores, with their sales and payouts summed. */
    public static function getEloquentQuery(): Builder
    {
        /** @var User $user */
        $user = auth()->user();

        return parent::getEloquentQuery()
            ->visibleTo($user)
            ->where('status', '!=', CampaignStatus::Draft)
            ->with(['organization', 'store'])
            ->withEarnings();
    }

    public static function getRelations(): array
    {
        return [
            'sales' => ParticipantSalesRelationManager::class,
            'payouts' => PayoutsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrganizationReports::route('/'),
            'view' => ViewOrganizationReport::route('/{record}'),
        ];
    }
}
