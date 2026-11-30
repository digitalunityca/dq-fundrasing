<?php

namespace App\Filament\Resources\Roles\Pages;

use App\Actions\UpdateRolePermissions;
use App\Enums\Permission;
use App\Enums\Role as RoleEnum;
use App\Filament\Resources\Roles\RoleResource;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Role;

class EditRole extends EditRecord
{
    protected static string $resource = RoleResource::class;

    public function getTitle(): string|Htmlable
    {
        return RoleEnum::from($this->getRecord()->name)->getLabel();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var Role $role */
        $role = $this->getRecord();

        $data['permissions'] = $role->permissions->pluck('name')->all();

        return $data;
    }

    /** @param  array<string, mixed>  $data */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Role $record */
        return UpdateRolePermissions::run(
            $record,
            array_map(fn (Permission|string $permission): Permission => $permission instanceof Permission ? $permission : Permission::from($permission), $data['permissions'] ?? []),
        );
    }
}
