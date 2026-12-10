<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Subscription expired') }} — {{ config('app.name') }}</title>

    @include('partials.favicon')

    @fonts

    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-stone-50 text-ink antialiased">
    <main class="mx-auto flex min-h-screen max-w-lg items-center px-5 py-16">
        <section class="w-full rounded-2xl border border-stone-200 bg-white px-6 py-8 shadow-sm sm:px-8">
            <p class="text-sm font-semibold text-brand">{{ config('app.name') }}</p>
            <h1 class="mt-3 text-2xl font-semibold tracking-tight text-ink">{{ __('Subscription expired') }}</h1>
            <p class="mt-3 text-[15px] leading-6 text-stone-600">{{ __('Your subscription has ended. Renew it to use the shop again.') }}</p>
            <p class="mt-2 text-sm text-stone-500">{{ __('Ended on :date', ['date' => $endedOn]) }}</p>

            <a
                href="{{ $whatsappUrl }}"
                target="_blank"
                rel="noopener noreferrer"
                class="mt-6 inline-flex h-11 w-full items-center justify-center rounded-[10px] bg-[#25D366] px-4 text-sm font-semibold text-white transition hover:bg-[#1ebe5d]"
            >{{ __('Renew on WhatsApp') }}</a>

            <p class="mt-3 text-center text-sm text-stone-600">
                <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer" class="font-medium text-ink underline decoration-stone-300 underline-offset-2 hover:decoration-ink">{{ $whatsappNumber }}</a>
            </p>

            @if ($impersonating)
                <form method="POST" action="{{ route('subscription.expired.leave') }}" class="mt-6">
                    @csrf
                    <button type="submit" class="inline-flex h-10 w-full items-center justify-center rounded-[10px] border border-stone-300 px-4 text-sm font-semibold text-ink transition hover:bg-stone-50">
                        {{ __('Back to superadmin') }}
                    </button>
                </form>
            @else
                <form method="POST" action="{{ route('filament.user.auth.logout') }}" class="mt-6">
                    @csrf
                    <button type="submit" class="inline-flex h-10 w-full items-center justify-center rounded-[10px] border border-stone-300 px-4 text-sm font-semibold text-ink transition hover:bg-stone-50">
                        {{ __('Log out') }}
                    </button>
                </form>
            @endif
        </section>
    </main>
</body>
</html>
