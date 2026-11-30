<?php

namespace App\Filament\Resources\Roles\Schemas;

use App\Enums\Permission;
use Filament\Forms\Components\CheckboxList;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class RoleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('Permissions'))
                    ->description(__('Choose the admin sections this role can use.'))
                    ->collapsible()
                    ->columnSpanFull()
                    ->schema([
                        CheckboxList::make('permissions')
                            ->hiddenLabel()
                            ->options(Permission::class)
                            ->columns(2)
                            ->bulkToggleable(),
                    ]),
            ]);
    }
}
