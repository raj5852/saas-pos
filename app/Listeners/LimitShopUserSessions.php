<?php

namespace App\Listeners;

use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\DB;

class LimitShopUserSessions
{
    public function handle(Login $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        $user = $event->user;

        if ($user->tenant_id === null || $user->is_superadmin || User::isImpersonating()) {
            return;
        }

        $currentSessionId = session()->getId();
        $activeSince = now()->subMinutes((int) config('session.lifetime'))->getTimestamp();

        $otherSessionIds = DB::table('sessions')
            ->join('users', 'users.id', '=', 'sessions.user_id')
            ->where('users.tenant_id', $user->tenant_id)
            ->where('sessions.id', '!=', $currentSessionId)
            ->where('sessions.last_activity', '>=', $activeSince)
            ->orderBy('sessions.last_activity')
            ->orderBy('sessions.id')
            ->pluck('sessions.id');

        $allowedOtherSessions = max(1, (int) config('session.max_concurrent')) - 1;

        if ($otherSessionIds->count() <= $allowedOtherSessions) {
            return;
        }

        $sessionIdsToForget = $otherSessionIds
            ->take($otherSessionIds->count() - $allowedOtherSessions)
            ->all();

        DB::transaction(function () use ($sessionIdsToForget): void {
            DB::table('sessions')->whereIn('id', $sessionIdsToForget)->delete();
        });
    }
}
