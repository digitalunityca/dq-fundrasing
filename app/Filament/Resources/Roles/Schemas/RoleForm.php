<?php

namespace App\Filament\Resources\Roles\Schemas;

use App\Enums\Permission;
use Filament\Forms\Components\CheckboxList;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class RoleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Tabs::make(__('Role'))
                    ->key('role_tabs')
                    ->tabs([
                        Tab::make(__('Permissions'))
                            ->key('permissions')
                            ->icon(Heroicon::OutlinedShieldCheck)
                            ->schema([
                                CheckboxList::make('permissions')
                                    ->label(__('Permissions'))
                                    ->helperText(__('Choose the admin sections this role can use.'))
                                    ->options(Permission::class)
                                    ->columns(2)
                                    ->bulkToggleable(),
                            ]),
                    ]),
            ]);
    }
}
