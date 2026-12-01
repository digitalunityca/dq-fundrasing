<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/** How the store paid the organization, outside the system. */
enum PayoutMethod: string implements HasLabel
{
    case Cheque = 'cheque';
    case BankTransfer = 'bank_transfer';
    case InteracTransfer = 'interac_transfer';
    case Cash = 'cash';
    case Other = 'other';

    public function getLabel(): string
    {
        return match ($this) {
            self::Cheque => __('Cheque'),
            self::BankTransfer => __('Bank transfer'),
            self::InteracTransfer => __('Interac e-Transfer'),
            self::Cash => __('Cash'),
            self::Other => __('Other'),
        };
    }
}
