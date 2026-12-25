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
            ->where('user_id', $user->id)
            ->where('id', '!=', $currentSessionId)
            ->where('last_activity', '>=', $activeSince)
            ->orderBy('last_activity')
            ->orderBy('id')
            ->pluck('id');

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
