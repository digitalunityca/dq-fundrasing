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
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

/** Copies a campaign's settings into a new draft, asking for its new name, subdomain and dates. */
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
            ->modalDescription(__('The new draft keeps the school, percentage, message and designs. It has no student codes.'))
            ->modalSubmitActionLabel(__('Duplicate'))
            ->fillForm(fn (Campaign $record): array => [
                'name' => $record->name,
                'slug' => Str::limit($record->slug, 35, '').'-'.($record->sale_starts_on->year + 1),
                'sale_starts_on' => $record->sale_starts_on->addYear()->toDateString(),
                'sale_ends_on' => $record->sale_ends_on->addYear()->toDateString(),
                'pickup_starts_on' => $record->pickup_starts_on->addYear()->toDateString(),
                'pickup_ends_on' => $record->pickup_ends_on->addYear()->toDateString(),
            ])
            ->schema([
                TextInput::make('name')
                    ->label(__('Name'))
                    ->required()
                    ->maxLength(255)
                    ->regex('/\pL/u')
                    ->validationMessages(['regex' => __('The name must contain letters.')]),
                TextInput::make('slug')
                    ->label(__('Subdomain'))
                    ->suffix('.'.config('platform.root_domain'))
                    ->required()
                    ->maxLength(40)
                    ->mutateStateForValidationUsing(fn (?string $state): string => Str::lower(trim((string) $state)))
                    ->rule(new CampaignSlug),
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

    private static function datePicker(string $name, string $label, ?string $after = null): DatePicker
    {
        return DatePicker::make($name)
            ->label($label)
            ->native(false)
            ->displayFormat('j M Y')
            ->firstDayOfWeek(7)
            ->closeOnDateSelection()
            ->required()
            ->when($after !== null, fn (DatePicker $picker): DatePicker => $picker
                ->minDate(fn (Get $get): ?string => $get($after))
                ->afterOrEqual($after));
    }
}
