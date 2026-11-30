<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Resources\Pages\PageResource;
use App\Models\Page;
use Filament\Resources\Pages\CreateRecord;

class CreatePage extends CreateRecord
{
    protected static string $resource = PageResource::class;

    /** A new page goes last in the footer. */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $data + ['position' => (int) Page::withTrashed()->max('position') + 1];
    }
}
