<?php

namespace App\Enums;

/**
 * One permission per admin section (or sensitive action within one).
 */
enum Permission: string
{
    case ManageUsers = 'manage users';
    case ManageRoles = 'manage roles';
    case ManageTaxes = 'manage taxes';
    case ManageCatalogue = 'manage catalogue';
    case ManageStores = 'manage stores';
    case ManageStorePrices = 'manage store prices';
    case ManageSchools = 'manage schools';
    case ManageCampaigns = 'manage campaigns';
    case ManageStudents = 'manage students';
    case ViewOrders = 'view orders';
    case ManageOrders = 'manage orders';
    case RefundOrders = 'refund orders';
    case MarkOrdersPickedUp = 'mark orders picked up';
    case ViewReports = 'view reports';

    /** @return list<self> */
    public static function for(Role $role): array
    {
        return match ($role) {
            Role::SuperAdmin => self::cases(),
            Role::Manager => [
                self::ManageStorePrices,
                self::ManageSchools,
                self::ManageCampaigns,
                self::ManageStudents,
                self::ViewOrders,
                self::ManageOrders,
                self::RefundOrders,
                self::MarkOrdersPickedUp,
                self::ViewReports,
            ],
            Role::StoreStaff => [
                self::ViewOrders,
                self::MarkOrdersPickedUp,
            ],
        };
    }
}
