<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectIfSubscriptionExpired
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->routeIs('filament.user.auth.logout')) {
            return $next($request);
        }

        $user = $request->user();

        if (! $user instanceof User || $user->tenant_id === null) {
            return $next($request);
        }

        if (Tenant::subscriptionEndedOn($user->tenant_id) !== null) {
            return redirect()->route('subscription.expired');
        }

        return $next($request);
    }
}
