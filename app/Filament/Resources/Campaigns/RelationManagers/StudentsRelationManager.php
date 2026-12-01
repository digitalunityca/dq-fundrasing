<?php

namespace App\Filament\Resources\Campaigns\RelationManagers;

use App\Filament\Resources\Campaigns\Actions\GenerateCodesAction;
use App\Filament\Resources\Campaigns\Actions\QrArchiveActions;
use App\Models\Campaign;
use App\Models\Student;
use App\Models\User;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** The campaign's student codes, each one the referral link printed on a QR card. */
class StudentsRelationManager extends RelationManager
{
    protected static string $relationship = 'students';

    protected static ?string $recordTitleAttribute = 'code';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Student codes');
    }

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        /** @var Campaign $ownerRecord */
        return (string) $ownerRecord->students()->count();
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        /** @var User|null $user */
        $user = auth()->user();

        return (bool) $user?->can('manageStudents', $ownerRecord);
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel(__('code'))
            ->pluralModelLabel(__('codes'))
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->withCount(['qrScans', 'orders']))
            ->columns([
                TextColumn::make('code')
                    ->label(__('Code'))
                    ->fontFamily('mono')
                    ->weight('semibold')
                    ->copyable()
                    ->searchable(),
                TextColumn::make('short_link')
                    ->label(__('Short link'))
                    ->state(fn (Student $record): string => $record->shortLink())
                    ->copyable()
                    ->copyableState(fn (Student $record): string => $record->referralUrl())
                    ->color('gray'),
                TextColumn::make('qr_scans_count')
                    ->label(__('Scans'))
                    ->numeric(),
                TextColumn::make('orders_count')
                    ->label(__('Orders'))
                    ->numeric(),
                TextColumn::make('created_at')
                    ->label(__('Generated on'))
                    ->date()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('id')
            ->filters([
                TrashedFilter::make(),
            ])
            ->headerActions([
                QrArchiveActions::download(fn (): Campaign => $this->getOwnerRecord()),
                QrArchiveActions::send(fn (): Campaign => $this->getOwnerRecord()),
                GenerateCodesAction::make(fn (): Campaign => $this->getOwnerRecord()),
            ])
            ->recordActions([
                QrArchiveActions::view(),
                DeleteAction::make()->authorizationTooltip(),
                RestoreAction::make(),
            ])
            ->toolbarActions([
                QrArchiveActions::downloadSelection(fn (): Campaign => $this->getOwnerRecord()),
                QrArchiveActions::sendSelection(fn (): Campaign => $this->getOwnerRecord()),
                BulkActionGroup::make([
                    DeleteBulkAction::make()->authorizeIndividualRecords('delete'),
                ]),
            ])
            ->emptyStateHeading(__('No codes yet'))
            ->emptyStateDescription(__('Ask the organization how many students take part, then generate that many codes.'))
            ->paginated([25, 50, 100]);
    }
}
