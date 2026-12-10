<?php

namespace App\Http\Controllers;

use App\Enums\PanelColor;
use App\Enums\ShopLocale;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ShopAppearanceController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user instanceof User || $user->tenant_id === null || $user->is_superadmin) {
            abort(403);
        }

        $validated = $request->validate([
            'locale' => ['required_without:primary_color', Rule::enum(ShopLocale::class)],
            'primary_color' => ['required_without:locale', Rule::enum(PanelColor::class)],
        ]);

        Setting::current()->update($validated);

        return back();
    }
}
