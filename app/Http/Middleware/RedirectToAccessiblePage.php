<?php

namespace App\Http\Middleware;

use App\Filament\Pages\Dashboard;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectToAccessiblePage
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->routeIs(Dashboard::getRouteName())) {
            return $next($request);
        }

        $homeUrl = User::panelHomeUrl();
        $dashboardPath = parse_url((string) Dashboard::getUrl(panel: 'user'), PHP_URL_PATH);
        $homePath = parse_url($homeUrl, PHP_URL_PATH);

        if (filled($homePath) && $homePath !== $dashboardPath) {
            return redirect($homeUrl);
        }

        return $next($request);
    }
}
