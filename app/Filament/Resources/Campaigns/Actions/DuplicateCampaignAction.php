<?php

namespace App\Filament\Resources\Campaigns\Actions;

use App\Actions\Campaigns\DuplicateCampaign;
use App\Filament\Resources\Campaigns\Actions\Concerns\ReportsValidationErrors;
use App\Filament\Resources\Campaigns\CampaignResource;
use App\Models\Campaign;
use App\Models\User;
use App\Rules\CampaignSlug;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

/** Copies a campaign's settings into a new draft, asking for its new name, address and dates. */
class DuplicateCampaignAction
{
    use ReportsValidationErrors;

    public static function make(): Action
    {
        return Action::make('duplicate')
            ->label(__('Duplicate'))
            ->icon(Heroicon::OutlinedDocumentDuplicate)
            ->color('gray')
            ->authorize('replicate')
            ->modalHeading(fn (Campaign $record): string => __('Duplicate “:name”', ['name' => $record->name]))
            ->modalDescription(__('The new draft keeps the organization, percentage, message and designs. Participants are not copied.'))
            ->modalSubmitActionLabel(__('Duplicate'))
            ->fillForm(fn (Campaign $record): array => [
                'name' => $name = self::nextYearName($record->name),
                'slug' => Campaign::suggestSlug($record->organization?->name, $name),
                'slug_follows_names' => true,
                'sale_starts_on' => $record->sale_starts_on->addYear()->toDateString(),
                'sale_ends_on' => $record->sale_ends_on->addYear()->toDateString(),
                'pickup_starts_on' => $record->pickup_starts_on->addYear()->toDateString(),
                'pickup_ends_on' => $record->pickup_ends_on->addYear()->toDateString(),
            ])
            ->schema([
                TextInput::make('name')
                    ->label(__('Name'))
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (?string $state, Get $get, Set $set, Campaign $record): void {
                        if ($get('slug_follows_names')) {
                            $set('slug', Campaign::suggestSlug($record->organization?->name, $state));
                        }
                    })
                    ->required()
                    ->maxLength(255)
                    ->regex('/\pL/u')
                    ->validationMessages(['regex' => __('The name must contain letters.')]),
                TextInput::make('slug')
                    ->label(__('Address'))
                    ->prefix(config('platform.root_domain').'/campagne/')
                    ->required()
                    ->maxLength(Campaign::SLUG_MAX_LENGTH)
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn (Set $set) => $set('slug_follows_names', false))
                    ->mutateStateForValidationUsing(fn (?string $state): string => Str::lower(trim((string) $state)))
                    ->rule(new CampaignSlug),
                Hidden::make('slug_follows_names')->dehydrated(false),
                Grid::make(2)->schema([
                    self::datePicker('sale_starts_on', __('Sales start')),
                    self::datePicker('sale_ends_on', __('Sales end'), 'sale_starts_on'),
                    self::datePicker('pickup_starts_on', __('Pickup starts'), 'sale_ends_on'),
                    self::datePicker('pickup_ends_on', __('Pickup ends'), 'pickup_starts_on'),
                ]),
            ])
            ->action(function (Action $action, Campaign $record, array $data): void {
                /** @var User $user */
                $user = auth()->user();

                $copy = self::attempt($action, fn (): Campaign => DuplicateCampaign::run($user, $record, $data));

                Notification::make()->success()->title(__('Campaign duplicated as a draft.'))->send();

                $action->redirect(CampaignResource::getUrl('edit', ['record' => $copy]));
            });
    }

    /** "Printemps 2026" → "Printemps 2027"; a name without a year is kept as is. */
    private static function nextYearName(string $name): string
    {
        return preg_replace_callback('/\b(20\d{2})\b/', fn (array $match): string => (string) ((int) $match[1] + 1), $name);
    }

    private static function datePicker(string $name, string $label, ?string $after = null): DatePicker
    {
        return DatePicker::make($name)
            ->label($label)
            ->native(false)
            ->firstDayOfWeek(7)
            ->closeOnDateSelection()
            ->required()
            ->when($after !== null, fn (DatePicker $picker): DatePicker => $picker
                ->minDate(fn (Get $get): ?string => $get($after))
                ->afterOrEqual($after));
    }
}
