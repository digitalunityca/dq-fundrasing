<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * One permission per admin section (or sensitive action within one).
 */
enum Permission: string implements HasLabel
{
    case ManageUsers = 'manage users';
    case ManageRoles = 'manage roles';
    case ManageTaxes = 'manage taxes';
    case ManageCatalogue = 'manage catalogue';
    case ViewStores = 'view stores';
    case ManageStores = 'manage stores';
    case ManageOrganizations = 'manage organizations';
    case ManageCampaigns = 'manage campaigns';
    case ManageStudents = 'manage students';
    case ViewOrders = 'view orders';
    case ManageOrders = 'manage orders';
    case RefundOrders = 'refund orders';
    case MarkOrdersPickedUp = 'mark orders picked up';
    case ViewReports = 'view reports';
    case ManagePayouts = 'manage payouts';
    case ViewProductionList = 'view production list';
    case ManagePages = 'manage pages';

    public function getLabel(): string
    {
        return match ($this) {
            self::ManageUsers => __('Manage users'),
            self::ManageRoles => __('Manage roles'),
            self::ManageTaxes => __('Manage taxes'),
            self::ManageCatalogue => __('Manage product catalogue'),
            self::ViewStores => __('View stores'),
            self::ManageStores => __('Manage stores'),
            self::ManageOrganizations => __('Manage organizations'),
            self::ManageCampaigns => __('Manage campaigns'),
            self::ManageStudents => __('Manage student codes'),
            self::ViewOrders => __('View orders'),
            self::ManageOrders => __('Manage orders'),
            self::RefundOrders => __('Refund orders'),
            self::MarkOrdersPickedUp => __('Mark orders picked up'),
            self::ViewReports => __('View reports'),
            self::ManagePayouts => __('Manage organization payouts'),
            self::ViewProductionList => __('View the production list'),
            self::ManagePages => __('Manage storefront pages'),
        };
    }

    /** @return list<self> */
    public static function for(Role $role): array
    {
        return match ($role) {
            Role::SuperAdmin => self::cases(),
            Role::Manager => [
                self::ViewStores,
                self::ManageOrganizations,
                self::ManageCampaigns,
                self::ManageStudents,
                self::ViewOrders,
                self::ManageOrders,
                self::RefundOrders,
                self::MarkOrdersPickedUp,
                self::ViewReports,
                self::ManagePayouts,
                self::ViewProductionList,
            ],
            Role::StoreStaff => [
                self::ViewOrders,
                self::MarkOrdersPickedUp,
                self::ViewProductionList,
            ],
        };
    }
}
