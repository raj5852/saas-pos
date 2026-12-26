@php
    $locale = app()->getLocale();
    $points = [
        __('Up to 5,000 products'),
        __('Sales Management'),
        __('Stock Management'),
    ];
@endphp

<aside class="shop-login-aside">
    <script @if ($nonce = \Illuminate\Support\Facades\Vite::cspNonce()) nonce="{{ $nonce }}" @endif>
        document.documentElement.classList.remove('dark');
    </script>
    <div class="shop-login-aside-glow" aria-hidden="true"></div>

    <div class="shop-login-aside-top">
        <a href="{{ route('home') }}" class="shop-login-brand">
            <img src="{{ asset('images/logo.jpg') }}" alt="{{ config('app.name') }}" width="40" height="40">
        </a>

        <div class="shop-login-lang" role="group" aria-label="{{ __('Language') }}">
            <a href="{{ route('guest.locale', 'en') }}" @class(['is-active' => $locale === 'en'])>EN</a>
            <a href="{{ route('guest.locale', 'bn') }}" @class(['is-active' => $locale === 'bn'])>BN</a>
        </div>
    </div>

    <div class="shop-login-aside-copy">
        <p class="shop-login-kicker">{{ __('SaaS POS for modern shops') }}</p>
        <h2>{{ __('Run your entire shop from one powerful POS') }}</h2>
        <ul>
            @foreach ($points as $point)
                <li>{{ $point }}</li>
            @endforeach
        </ul>
    </div>

    <p class="shop-login-aside-foot">&copy; {{ now()->year }} {{ config('app.name') }}. {{ __('All rights reserved.') }}</p>
</aside>
