<?php

namespace App\Enums;

enum LoginHistoryStatus: string
{
    case Login = 'login';
    case Logout = 'logout';

    public function label(): string
    {
        return match ($this) {
            self::Login => 'Login',
            self::Logout => 'Logout',
        };
    }
}
