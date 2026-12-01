<?php

namespace App\Enums;

enum CustomerLedgerType: string
{
    case Opening = 'opening';
    case Sale = 'sale';
    case Payment = 'payment';
    case Receipt = 'receipt';
    case Wallet = 'wallet';
}
