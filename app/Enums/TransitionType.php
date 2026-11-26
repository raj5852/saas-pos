<?php

namespace App\Enums;

enum TransitionType: string
{
    case OpeningBalance = 'opening_balance';
    case Received = 'received';
    case Spent = 'spent';
}
