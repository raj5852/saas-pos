<?php

namespace App\Enums;

enum SupplierLedgerType: string
{
    case Opening = 'opening';
    case Purchase = 'purchase';
    case Payment = 'payment';
    case Receipt = 'receipt';
    case Wallet = 'wallet';
}
