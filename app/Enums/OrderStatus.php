<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum OrderStatus: string implements HasColor, HasLabel
{
    case PendingPayment = 'pending_payment';
    case Paid = 'paid';
    case PickedUp = 'picked_up';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';

    /** Statuses that count towards sales and the organization's earned amount. */
    public static function counted(): array
    {
        return [self::Paid, self::PickedUp];
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::PendingPayment => __('Payment pending'),
            self::Paid => __('Paid'),
            self::PickedUp => __('Picked up'),
            self::Cancelled => __('Cancelled'),
            self::Refunded => __('Refunded'),
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::PendingPayment => 'gray',
            self::Paid => 'success',
            self::PickedUp => 'info',
            self::Cancelled, self::Refunded => 'danger',
        };
    }
}
