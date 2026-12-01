<?php

namespace App\Filament\Resources\Campaigns\RelationManagers;

use App\Actions\Participants\AddParticipants;
use App\Actions\Participants\RenameParticipant;
use App\Models\Campaign;
use App\Models\Participant;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * The people raising money in the campaign. Buyers pick one of them at
 * checkout; the storefront shows only their first name and last initial.
 */
class ParticipantsRelationManager extends RelationManager
{
    protected static string $relationship = 'participants';

    protected static ?string $recordTitleAttribute = 'name';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Participants');
    }

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        /** @var Campaign $ownerRecord */
        return (string) $ownerRecord->participants()->count();
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->label(__('Name'))
                ->required()
                ->maxLength(AddParticipants::MAX_NAME_LENGTH),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel(__('participant'))
            ->pluralModelLabel(__('participants'))
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->withCount('orders'))
            ->columns([
                TextColumn::make('name')
                    ->label(__('Name'))
                    ->weight('semibold')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('public_name')
                    ->label(__('Shown to buyers as'))
                    ->state(fn (Participant $record): string => $record->publicName())
                    ->color('gray'),
                TextColumn::make('orders_count')
                    ->label(__('Orders'))
                    ->numeric(),
            ])
            ->defaultSort('name')
            ->filters([
                TrashedFilter::make(),
            ])
            ->headerActions([
                Action::make('addParticipants')
                    ->label(__('Add participants'))
                    ->icon(Heroicon::OutlinedUserPlus)
                    ->visible(fn (): bool => self::user()->can('update', $this->getOwnerRecord()))
                    ->schema([
                        Textarea::make('names')
                            ->label(__('Names'))
                            ->helperText(__('One name per line, written as you like. Names already in the campaign are skipped.'))
                            ->rows(10)
                            ->required(),
                    ])
                    ->action(function (array $data): void {
                        /** @var Campaign $campaign */
                        $campaign = $this->getOwnerRecord();
                        $added = AddParticipants::run(self::user(), $campaign, $data['names']);

                        Notification::make()
                            ->success()
                            ->title(trans_choice(':count participant added.|:count participants added.', $added->count()))
                            ->send();
                    }),
            ])
            ->recordActions([
                EditAction::make()
                    ->using(fn (Participant $record, array $data): Participant => RenameParticipant::run(self::user(), $record, $data['name'])),
                DeleteAction::make()->authorizationTooltip(),
                RestoreAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->authorizeIndividualRecords('delete'),
                ]),
            ])
            ->emptyStateHeading(__('No participants yet'))
            ->emptyStateDescription(__('Add the names of the people raising money. Without names, buyers simply give to the organization.'))
            ->paginated([25, 50, 100]);
    }

    private static function user(): User
    {
        /** @var User */
        return auth()->user();
    }
}
