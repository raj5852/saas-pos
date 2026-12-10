<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class GuestLocaleController extends Controller
{
    /**
     * @param  'en'|'bn'  $locale
     */
    public function __invoke(Request $request, string $locale): RedirectResponse
    {
        if (! in_array($locale, ['en', 'bn'], true)) {
            abort(404);
        }

        $request->session()->put('guest_locale', $locale);

        return redirect()->back(fallback: route('home'));
    }
}
