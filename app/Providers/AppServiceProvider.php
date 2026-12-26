<?php

namespace App\Providers;

use App\Listeners\LimitShopUserSessions;
use App\Listeners\RecordLoginHistory;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen(Login::class, [RecordLoginHistory::class, 'handleLogin']);
        Event::listen(Login::class, [LimitShopUserSessions::class, 'handle']);
        Event::listen(Logout::class, [RecordLoginHistory::class, 'handleLogout']);

        Gate::before(function (User $user, string $ability, array $arguments = []): ?bool {
            if ($user->tenant_id === null) {
                return null;
            }

            $record = $arguments[0] ?? null;

            if ($ability === 'delete' && $record instanceof Role && $record->name === Role::OWNER) {
                return false;
            }

            return $user->hasRole(Role::OWNER) ? true : null;
        });
    }
}
