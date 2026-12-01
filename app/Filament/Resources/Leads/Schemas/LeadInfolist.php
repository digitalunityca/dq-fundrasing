<?php

namespace App\Filament\Resources\Leads\Schemas;

use App\Filament\Resources\Organizations\OrganizationResource;
use App\Models\Lead;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\TextSize;
use Filament\Support\Icons\Heroicon;

/**
 * One request: what the group told us on the left, follow-up on the right
 * (status, organization it became, contact, dates).
 */
class LeadInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'lg' => 3])
            ->components([
                Section::make(__('Request'))
                    ->columnSpan(['lg' => 2])
                    ->columns(2)
                    ->schema([
                        TextEntry::make('organization_name')->label(__('Organization'))->weight('bold')->size(TextSize::Large)->columnSpanFull(),
                        TextEntry::make('group_type')->label(__('Type of group')),
                        TextEntry::make('city')->label(__('City')),
                        TextEntry::make('expected_participants')->label(__('Expected participants'))->placeholder('—'),
                        TextEntry::make('desired_period')->label(__('Desired period'))->placeholder('—'),
                        TextEntry::make('message')->label(__('Message'))->placeholder(__('No message'))->columnSpanFull()
                            ->formatStateUsing(fn (string $state): string => nl2br(e($state)))->html(),
                        TextEntry::make('notes')->label(__('Notes'))->placeholder(__('No notes yet'))->columnSpanFull()
                            ->formatStateUsing(fn (string $state): string => nl2br(e($state)))->html(),
                    ]),
                Section::make()->schema([
                    Section::make(__('Follow-up'))
                        ->contained(false)
                        ->schema([
                            TextEntry::make('status')->label(__('Status'))->badge(),
                            TextEntry::make('organization.name')->label(__('Organization created'))
                                ->icon(Heroicon::OutlinedAcademicCap)
                                ->color('primary')
                                ->weight('bold')
                                ->url(fn (Lead $record): ?string => $record->organization && ! $record->organization->trashed()
                                    ? OrganizationResource::getUrl('edit', ['record' => $record->organization])
                                    : null)
                                ->visible(fn (Lead $record): bool => $record->isConverted()),
                        ]),
                    Section::make(__('Contact'))
                        ->contained(false)
                        ->dense()
                        ->schema([
                            TextEntry::make('contact_name')->hiddenLabel()->weight('bold'),
                            TextEntry::make('email')->hiddenLabel()
                                ->icon(Heroicon::OutlinedEnvelope)
                                ->url(fn (Lead $record): string => 'mailto:'.$record->email)
                                ->copyable(),
                            TextEntry::make('phone')->hiddenLabel()
                                ->icon(Heroicon::OutlinedPhone)
                                ->url(fn (Lead $record): string => 'tel:+1'.preg_replace('/\D/', '', $record->phone)),
                        ]),
                    Section::make(__('History'))
                        ->contained(false)
                        ->columns(2)
                        ->dense()
                        ->schema([
                            TextEntry::make('created_at')->label(__('Received'))->dateTime()->size(TextSize::Small)->color('gray'),
                            TextEntry::make('converted_at')->label(__('Converted'))->dateTime()->size(TextSize::Small)->color('gray')
                                ->visible(fn (Lead $record): bool => $record->converted_at !== null),
                            TextEntry::make('locale')->label(__('Language'))->size(TextSize::Small)->color('gray')
                                ->formatStateUsing(fn (string $state): string => $state === 'en' ? 'English' : 'Français'),
                        ]),
                ]),
            ]);
    }
}
