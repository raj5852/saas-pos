<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

class ApplyTenantLocale
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        $locale = null;

        if ($user instanceof User && $user->tenant_id !== null) {
            $locale = Setting::locale();
        } elseif (in_array($request->session()->get('guest_locale'), ['en', 'bn'], true)) {
            $locale = $request->session()->get('guest_locale');
        }

        if (is_string($locale)) {
            app()->setLocale($locale);
            Carbon::setLocale($locale);
        }

        return $next($request);
    }
}
