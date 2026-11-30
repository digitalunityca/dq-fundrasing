<?php

namespace App\Enums;

enum OrderStatus: string
{
    case PendingPayment = 'pending_payment';
    case Paid = 'paid';
    case PickedUp = 'picked_up';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';

    /** Statuses that count towards sales and the school's earned amount. */
    public static function counted(): array
    {
        return [self::Paid, self::PickedUp];
    }
}
