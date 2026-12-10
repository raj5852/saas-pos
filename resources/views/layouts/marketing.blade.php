<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ __('Modern POS software for shops in Bangladesh. One unlimited plan—sales, stock, purchases, dues, and reports.') }}">

    <title>{{ $title ?? config('app.name') }} — {{ __('All-in-One POS') }}</title>

    @include('partials.favicon')

    @fonts

    @vite(['resources/css/app.css', 'resources/js/home.js'])
</head>
<body class="min-h-screen bg-white text-slate-900 antialiased">
    <header class="sticky top-0 z-50 border-b border-slate-200/80 bg-white/95 backdrop-blur-md">
        <div class="mx-auto flex h-[66px] max-w-[1240px] items-center justify-between gap-6 px-5 sm:px-8">
            <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2.5">
                <svg width="28" height="18" viewBox="0 0 60 40" fill="currentColor" class="text-brand" aria-hidden="true">
                    <rect x="0" y="0" width="5" height="40"></rect>
                    <rect x="8" y="0" width="3" height="40"></rect>
                    <rect x="14" y="7" width="4" height="26"></rect>
                    <rect x="21" y="12" width="3" height="16"></rect>
                    <rect x="27.5" y="8" width="5" height="10"></rect>
                    <rect x="27.5" y="22" width="5" height="10"></rect>
                    <rect x="36" y="12" width="3" height="16"></rect>
                    <rect x="42" y="7" width="4" height="26"></rect>
                    <rect x="49" y="0" width="3" height="40"></rect>
                    <rect x="55" y="0" width="5" height="40"></rect>
                </svg>
                <span class="text-[17px] font-semibold tracking-tight text-ink">{{ config('app.name') }}</span>
            </a>

            <nav class="hidden items-center gap-1 text-[14.5px] font-medium text-stone-700 lg:flex" aria-label="{{ __('Primary') }}">
                <a href="#pricing" class="rounded-md px-3.5 py-2 transition hover:bg-stone-100 hover:text-ink">{{ __('Pricing') }}</a>
                <a href="#features" class="rounded-md px-3.5 py-2 transition hover:bg-stone-100 hover:text-ink">{{ __('Features') }}</a>
                <a href="#why-us" class="rounded-md px-3.5 py-2 transition hover:bg-stone-100 hover:text-ink">{{ __('Why us') }}</a>
                <a href="#faq" class="rounded-md px-3.5 py-2 transition hover:bg-stone-100 hover:text-ink">{{ __('FAQ') }}</a>
            </nav>

            <div class="flex items-center gap-2">
                <div class="hidden items-center rounded-[10px] px-1 text-[13px] font-semibold text-stone-600 sm:flex" role="group" aria-label="{{ __('Language') }}">
                    <a href="{{ route('guest.locale', 'en') }}" class="rounded-md px-2 py-1.5 {{ $locale === 'en' ? 'bg-stone-100 text-ink' : 'hover:bg-stone-100 hover:text-ink' }}">{{ __('EN') }}</a>
                    <a href="{{ route('guest.locale', 'bn') }}" class="rounded-md px-2 py-1.5 {{ $locale === 'bn' ? 'bg-stone-100 text-ink' : 'hover:bg-stone-100 hover:text-ink' }}">{{ __('BN') }}</a>
                </div>

                @auth
                    <a
                        href="{{ \App\Models\User::panelHomeUrl() }}"
                        class="inline-flex h-10 items-center rounded-[10px] bg-brand px-4 text-sm font-semibold text-white transition hover:bg-blue-700"
                    >{{ __('Dashboard') }}</a>
                @else
                    <a
                        href="{{ route('filament.user.auth.login') }}"
                        class="hidden h-10 items-center rounded-[10px] border-[1.5px] border-stone-300 px-4 text-sm font-semibold text-ink transition hover:border-brand sm:inline-flex"
                    >{{ __('Log in') }}</a>
                    <a
                        href="#pricing"
                        class="inline-flex h-10 items-center rounded-[10px] bg-brand px-4 text-sm font-semibold text-white transition hover:bg-blue-700"
                    >{{ __('View pricing') }}</a>
                @endauth

                <details class="relative lg:hidden">
                    <summary class="flex size-10 cursor-pointer list-none items-center justify-center rounded-lg text-stone-700 marker:content-none hover:bg-stone-100 [&::-webkit-details-marker]:hidden">
                        <span class="sr-only">{{ __('Primary') }}</span>
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M4 7h16M4 12h16M4 17h16" stroke-linecap="round" />
                        </svg>
                    </summary>
                    <nav class="absolute right-0 mt-2 w-52 rounded-xl border border-stone-200 bg-white p-2 text-sm shadow-xl" aria-label="{{ __('Primary') }}">
                        <a href="#pricing" class="block rounded-lg px-3 py-2.5 text-stone-700 hover:bg-stone-50">{{ __('Pricing') }}</a>
                        <a href="#features" class="block rounded-lg px-3 py-2.5 text-stone-700 hover:bg-stone-50">{{ __('Features') }}</a>
                        <a href="#why-us" class="block rounded-lg px-3 py-2.5 text-stone-700 hover:bg-stone-50">{{ __('Why us') }}</a>
                        <a href="#faq" class="block rounded-lg px-3 py-2.5 text-stone-700 hover:bg-stone-50">{{ __('FAQ') }}</a>
                        <a href="{{ route('guest.locale', $locale === 'bn' ? 'en' : 'bn') }}" class="block rounded-lg px-3 py-2.5 text-stone-700 hover:bg-stone-50 sm:hidden">{{ $locale === 'bn' ? __('EN') : __('BN') }}</a>
                        @guest
                            <a href="{{ route('filament.user.auth.login') }}" class="block rounded-lg px-3 py-2.5 font-semibold text-ink hover:bg-stone-50">{{ __('Log in') }}</a>
                        @endguest
                    </nav>
                </details>
            </div>
        </div>
    </header>

    <main>
        @yield('content')
    </main>

    <footer class="bg-ink text-slate-400">
        <div class="mx-auto flex max-w-[1240px] flex-col gap-3 px-5 py-10 text-sm sm:flex-row sm:items-center sm:justify-between sm:px-8">
            <p>&copy; {{ now()->year }} {{ config('app.name') }}. {{ __('All rights reserved.') }}</p>
            <p>{{ __('One plan. Every feature. Grow without limits.') }}</p>
        </div>
    </footer>
</body>
</html>
