<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('partials.marketing-seo')

    @include('partials.favicon')

    @fonts

    @vite(['resources/css/app.css', 'resources/js/home.js'])
</head>
<body class="min-h-screen bg-white text-slate-900 antialiased">
    @php
        $locale = in_array(app()->getLocale(), ['en', 'bn'], true) ? app()->getLocale() : 'en';
    @endphp
    <header class="sticky top-0 z-50 border-b border-slate-200/80 bg-white/95 backdrop-blur-md">
        <div class="mx-auto flex h-[66px] max-w-[1240px] items-center justify-between gap-6 px-5 sm:px-8">
            <a href="{{ route('home') }}" class="flex shrink-0 items-center">
                <img src="{{ asset('images/logo.jpg') }}" alt="{{ config('app.name') }}" class="size-10 object-contain" width="40" height="40">
            </a>

            <nav class="hidden items-center gap-1 text-[14.5px] font-medium text-stone-700 lg:flex" aria-label="{{ __('Primary') }}">
                <a href="{{ route('home') }}#pricing" class="rounded-md px-3.5 py-2 transition hover:bg-stone-100 hover:text-ink">{{ __('Pricing') }}</a>
                <a href="{{ route('home') }}#features" class="rounded-md px-3.5 py-2 transition hover:bg-stone-100 hover:text-ink">{{ __('Features') }}</a>
                <a href="{{ route('home') }}#why-us" class="rounded-md px-3.5 py-2 transition hover:bg-stone-100 hover:text-ink">{{ __('Why us') }}</a>
                <a href="{{ route('home') }}#faq" class="rounded-md px-3.5 py-2 transition hover:bg-stone-100 hover:text-ink">{{ __('FAQ') }}</a>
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
                        href="{{ route('home') }}#pricing"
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
                        <a href="{{ route('home') }}#pricing" class="block rounded-lg px-3 py-2.5 text-stone-700 hover:bg-stone-50">{{ __('Pricing') }}</a>
                        <a href="{{ route('home') }}#features" class="block rounded-lg px-3 py-2.5 text-stone-700 hover:bg-stone-50">{{ __('Features') }}</a>
                        <a href="{{ route('home') }}#why-us" class="block rounded-lg px-3 py-2.5 text-stone-700 hover:bg-stone-50">{{ __('Why us') }}</a>
                        <a href="{{ route('home') }}#faq" class="block rounded-lg px-3 py-2.5 text-stone-700 hover:bg-stone-50">{{ __('FAQ') }}</a>
                        <a href="{{ route('about') }}" class="block rounded-lg px-3 py-2.5 text-stone-700 hover:bg-stone-50">{{ __('About') }}</a>
                        <a href="{{ route('privacy') }}" class="block rounded-lg px-3 py-2.5 text-stone-700 hover:bg-stone-50">{{ __('Privacy Policy') }}</a>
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
            <div class="flex flex-col gap-1.5">
                <p>&copy; {{ now()->year }} {{ config('app.name') }}. {{ __('All rights reserved.') }}</p>
                <p>
                    @if ($locale === 'bn')
                        <a
                            href="https://esolutionbangla.com/"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="font-medium text-slate-300 transition hover:text-white"
                        >ESolution Bd</a>{{ __('-era product') }}
                    @else
                        {{ __('A product of') }}
                        <a
                            href="https://esolutionbangla.com/"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="font-medium text-slate-300 transition hover:text-white"
                        >ESolution Bd</a>
                    @endif
                </p>
            </div>
            <nav class="flex flex-wrap gap-x-5 gap-y-2" aria-label="{{ __('About') }}">
                <a href="{{ route('about') }}" class="transition hover:text-white">{{ __('About') }}</a>
                <a href="{{ route('privacy') }}" class="transition hover:text-white">{{ __('Privacy Policy') }}</a>
                <a href="https://wa.me/8801316288272" target="_blank" rel="noopener noreferrer" class="transition hover:text-white">WhatsApp</a>
            </nav>
        </div>
    </footer>
</body>
</html>
