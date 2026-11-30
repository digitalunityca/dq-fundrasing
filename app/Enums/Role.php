<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum Role: string implements HasLabel
{
    case SuperAdmin = 'super_admin';
    case Manager = 'manager';
    case StoreStaff = 'store_staff';

    public function getLabel(): string
    {
        return match ($this) {
            self::SuperAdmin => __('Super Admin'),
            self::Manager => __('Manager'),
            self::StoreStaff => __('Store staff'),
        };
    }
}
