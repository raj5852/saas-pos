<?php

namespace App\Http\Controllers;

use App\Filament\Superadmin\Pages\Dashboard as SuperadminDashboard;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class SubscriptionExpiredController extends Controller
{
    private const WHATSAPP_NUMBER = '8801316288272';

    public function __invoke(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return redirect()->route('filament.user.auth.login');
        }

        $endedOn = Tenant::subscriptionEndedOn($user->tenant_id);

        if ($endedOn === null) {
            return redirect()->route('filament.user.pages.dashboard');
        }

        $this->useShopLocale();

        return view('subscription-expired', [
            'endedOn' => Carbon::parse($endedOn)->translatedFormat('j F Y'),
            'whatsappNumber' => '+'.self::WHATSAPP_NUMBER,
            'whatsappUrl' => 'https://wa.me/'.self::WHATSAPP_NUMBER.'?text='.rawurlencode(__('Hello, I want to renew my shop subscription.')),
            'impersonating' => User::isImpersonating(),
        ]);
    }

    public function leave(): RedirectResponse
    {
        try {
            User::leaveImpersonation();
        } catch (AuthorizationException) {
            abort(403);
        }

        return redirect(SuperadminDashboard::getUrl(panel: 'superadmin'));
    }

    private function useShopLocale(): void
    {
        $locale = Setting::locale();
        app()->setLocale($locale);
        Carbon::setLocale($locale);
    }
}
