<?php

namespace App\Filament\Resources\Leads\Tables;

use App\Actions\Leads\ChangeLeadStatus;
use App\Actions\Leads\ConvertLeadToOrganization;
use App\Actions\Leads\SaveLeadNotes;
use App\Enums\GroupType;
use App\Enums\LeadStatus;
use App\Filament\Resources\Organizations\OrganizationResource;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\User;
use App\Rules\NotTaken;
use App\Rules\PersonName;
use App\Rules\PhoneNumber;
use App\Support\Text;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class LeadsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')
                    ->label(__('Received'))
                    ->date()
                    ->sortable(),
                TextColumn::make('organization_name')
                    ->label(__('Organization'))
                    ->weight('bold')
                    ->description(fn (Lead $record): string => $record->group_type->getLabel())
                    ->searchable(query: fn (Builder $query, string $search): Builder => self::search($query, $search))
                    ->sortable(),
                TextColumn::make('city')
                    ->label(__('City'))
                    ->sortable(),
                TextColumn::make('contact_name')
                    ->label(__('Contact'))
                    ->description(fn (Lead $record): string => $record->phone),
                TextColumn::make('expected_participants')
                    ->label(__('Participants'))
                    ->placeholder('—')
                    ->alignEnd()
                    ->toggleable(),
                TextColumn::make('desired_period')
                    ->label(__('Period'))
                    ->placeholder('—')
                    ->toggleable(),
                SelectColumn::make('status')
                    ->label(__('Status'))
                    ->options(fn (?Lead $record): array => $record?->isConverted()
                        ? [LeadStatus::Converted->value => LeadStatus::Converted->getLabel()]
                        : LeadStatus::selectable())
                    ->selectablePlaceholder(false)
                    ->disabled(fn (Lead $record): bool => $record->isConverted() || ! self::user()->can('update', $record))
                    ->updateStateUsing(function (Lead $record, string $state): string {
                        ChangeLeadStatus::run(self::user(), $record, LeadStatus::from($state));
                        Notification::make()->success()->title(__('Status changed'))->send();

                        return $state;
                    }),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label(__('Status'))
                    ->options(LeadStatus::class)
                    ->multiple(),
                SelectFilter::make('group_type')
                    ->label(__('Type of group'))
                    ->options(GroupType::class),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->authorizeIndividualRecords('delete'),
                    RestoreBulkAction::make()->authorizeIndividualRecords('restore'),
                ]),
            ]);
    }

    public static function changeStatusAction(): Action
    {
        return Action::make('changeStatus')
            ->label(__('Change status'))
            ->icon(Heroicon::OutlinedArrowsRightLeft)
            ->color('gray')
            ->visible(fn (Lead $record): bool => ! $record->isConverted() && self::user()->can('update', $record))
            ->fillForm(fn (Lead $record): array => ['status' => $record->status->value])
            ->schema([
                Select::make('status')
                    ->label(__('Status'))
                    ->options(LeadStatus::selectable())
                    ->selectablePlaceholder(false)
                    ->required(),
            ])
            ->action(function (Lead $record, array $data): void {
                ChangeLeadStatus::run(self::user(), $record, LeadStatus::from($data['status']));
                Notification::make()->success()->title(__('Status changed'))->send();
            });
    }

    public static function notesAction(): Action
    {
        return Action::make('notes')
            ->label(fn (Lead $record): string => filled($record->notes) ? __('Edit notes') : __('Add notes'))
            ->icon(Heroicon::OutlinedPencilSquare)
            ->color('gray')
            ->visible(fn (Lead $record): bool => self::user()->can('update', $record))
            ->fillForm(fn (Lead $record): array => ['notes' => $record->notes])
            ->schema([
                Textarea::make('notes')
                    ->label(__('Notes'))
                    ->helperText(__('Only staff see these notes.'))
                    ->rows(6)
                    ->maxLength(5000),
            ])
            ->action(function (Lead $record, array $data): void {
                SaveLeadNotes::run(self::user(), $record, $data['notes'] ?? null);
                Notification::make()->success()->title(__('Notes saved'))->send();
            });
    }

    /** Creates the organization from the lead (fields prefilled, editable), then opens it to add the logo. */
    public static function convertAction(): Action
    {
        return Action::make('convert')
            ->label(__('Convert to organization'))
            ->icon(Heroicon::OutlinedAcademicCap)
            ->visible(fn (Lead $record): bool => self::user()->can('convert', $record))
            ->modalHeading(__('Convert to organization'))
            ->modalDescription(__('Creates the organization from this request and marks the request converted. You can add the logo next.'))
            ->modalSubmitActionLabel(__('Create the organization'))
            ->fillForm(fn (Lead $record): array => ConvertLeadToOrganization::prefill($record))
            ->schema([
                TextInput::make('name')
                    ->label(__('Name'))
                    ->required()
                    ->maxLength(255)
                    ->regex('/\pL/u')
                    ->validationMessages(['regex' => __('The organization name must contain letters.')])
                    ->rule(fn (): NotTaken => NotTaken::organizationName()),
                TextInput::make('contact_name')
                    ->label(__('Contact name'))
                    ->required()
                    ->maxLength(255)
                    ->rule(new PersonName),
                TextInput::make('contact_email')
                    ->label(__('Contact email'))
                    ->email()
                    ->mutateStateForValidationUsing(fn (?string $state): ?string => Text::email($state))
                    ->rule('email:rfc,dns')
                    ->maxLength(255),
                TextInput::make('contact_phone')
                    ->label(__('Contact phone'))
                    ->type('tel')
                    ->mask('(999) 999-9999')
                    ->rule(new PhoneNumber),
                TextInput::make('default_earned_percentage')
                    ->label(__('Default earned percentage'))
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(100)
                    ->step(0.01)
                    ->rule('decimal:0,2')
                    ->suffix('%')
                    ->required(),
            ])
            ->action(function (Lead $record, array $data, Action $action): void {
                $organization = ConvertLeadToOrganization::run(self::user(), $record, $data);

                Notification::make()->success()->title(__('Organization created'))->send();

                $action->redirect(OrganizationResource::getUrl('edit', ['record' => $organization]));
            });
    }

    /** By organization name or city; an exact email finds the lead through its hash. */
    private static function search(Builder $query, string $search): Builder
    {
        $search = trim($search);

        if (str_contains($search, '@')) {
            return $query->where('email_hash', Customer::hashEmail($search));
        }

        return $query->where(fn (Builder $query): Builder => $query
            ->where('organization_name', 'like', "%{$search}%")
            ->orWhere('city', 'like', "%{$search}%"));
    }

    private static function user(): User
    {
        /** @var User */
        return auth()->user();
    }
}
