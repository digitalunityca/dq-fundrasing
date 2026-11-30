<?php

namespace App\Filament\Resources\Roles\Tables;

use App\Enums\Role as RoleEnum;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Spatie\Permission\Models\Role;

class RolesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('Role'))
                    ->formatStateUsing(fn (string $state): string => RoleEnum::tryFrom($state)?->getLabel() ?? $state),
                TextColumn::make('permissions_count')
                    ->label(__('Permissions')),
                TextColumn::make('users_count')
                    ->label(__('Users')),
            ])
            ->paginated(false)
            ->recordActions([
                EditAction::make()
                    ->visible(fn (Role $record): bool => $record->name !== RoleEnum::SuperAdmin->value),
            ]);
    }
}
