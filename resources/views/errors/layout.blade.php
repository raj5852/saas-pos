<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') — {{ config('app.name') }}</title>

    @include('partials.favicon')

    @fonts

    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-stone-50 text-ink antialiased">
    <main class="mx-auto flex min-h-screen max-w-lg items-center px-5 py-16">
        <section class="w-full rounded-2xl border border-stone-200 bg-white px-6 py-8 text-center shadow-sm sm:px-8">
            <a href="{{ route('home') }}" class="inline-flex items-center justify-center">
                <img src="{{ asset('images/logo.jpg') }}" alt="{{ config('app.name') }}" class="size-12 object-contain" width="48" height="48">
            </a>

            <p class="mt-6 text-sm font-semibold tracking-wide text-brand">@yield('code')</p>
            <h1 class="mt-2 text-2xl font-semibold tracking-tight text-ink">@yield('heading')</h1>
            <p class="mt-3 text-[15px] leading-6 text-stone-600">@yield('message')</p>

            <a
                href="{{ route('home') }}"
                class="mt-6 inline-flex h-11 w-full items-center justify-center rounded-[10px] bg-brand px-4 text-sm font-semibold text-white transition hover:bg-blue-700"
            >{{ __('Back to home') }}</a>
        </section>
    </main>
</body>
</html>
