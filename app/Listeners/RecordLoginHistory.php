<?php

namespace App\Listeners;

use App\Enums\LoginHistoryStatus;
use App\Models\LoginHistory;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;

class RecordLoginHistory
{
    public function handleLogin(Login $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        LoginHistory::record($event->user, LoginHistoryStatus::Login);
    }

    public function handleLogout(Logout $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        LoginHistory::record($event->user, LoginHistoryStatus::Logout);
    }
}
