@extends('layouts.marketing')

@section('content')
    @php
        $defaultDuration = collect($durations)->firstWhere('highlight', true) ?? $durations[0];
        $loginUrl = route('filament.user.auth.login');
        $heroFeatures = array_slice($features, 0, 3);
        $cardFeatures = array_slice($features, 0, 8);
    @endphp

    <section class="relative overflow-hidden bg-ink">
        <div
            aria-hidden="true"
            class="pointer-events-none absolute inset-0"
            style="background-image: linear-gradient(to right, rgba(148,163,184,0.07) 1px, transparent 1px), linear-gradient(to bottom, rgba(148,163,184,0.07) 1px, transparent 1px); background-size: 56px 56px;"
        ></div>
        <div aria-hidden="true" class="hero-drift pointer-events-none absolute -top-24 right-[8%] size-[420px] rounded-full bg-brand/30 blur-3xl"></div>
        <div aria-hidden="true" class="hero-drift pointer-events-none absolute bottom-0 left-[6%] size-[280px] rounded-full bg-blue-400/15 blur-3xl" style="animation-delay: -6s"></div>

        <div class="relative mx-auto grid max-w-[1240px] items-center gap-14 px-5 py-20 sm:px-8 sm:py-24 lg:grid-cols-[minmax(0,560px)_1fr] lg:py-28">
            <div>
                <p class="hero-rise inline-flex items-center gap-2 rounded-full border border-blue-400/30 bg-blue-400/10 px-3.5 py-1.5 text-xs font-bold tracking-[0.14em] text-blue-200 uppercase">
                    <span class="hero-pulse size-1.5 rounded-full bg-blue-400"></span>
                    {{ __('SaaS POS for modern shops') }}
                </p>
                <h1 class="hero-rise mt-6 max-w-xl text-[2.4rem] font-semibold leading-[1.12] tracking-[-0.04em] text-white sm:text-5xl sm:leading-[1.08]" style="animation-delay: 0.08s">
                    {{ __('Run your entire shop from one powerful POS') }}
                </h1>
                <p class="hero-rise mt-5 max-w-md text-base leading-7 text-slate-400 sm:text-lg" style="animation-delay: 0.16s">
                    {{ __('All-in-One POS – Everything Unlimited. No per-seat fees, no feature gates—just pick how long you want to subscribe.') }}
                </p>
                <div class="hero-rise mt-8 flex flex-col gap-3 sm:flex-row" style="animation-delay: 0.24s">
                    <a
                        href="#pricing"
                        class="inline-flex h-[52px] items-center justify-center rounded-xl bg-brand px-7 text-[15px] font-semibold text-white shadow-[0_10px_30px_-8px_rgba(37,99,235,0.8)] transition hover:bg-blue-500"
                    >
                        {{ __('View pricing') }}
                    </a>
                    <a
                        href="{{ $loginUrl }}"
                        class="inline-flex h-[52px] items-center justify-center rounded-xl border border-white/15 bg-white/5 px-6 text-[15px] font-semibold text-white backdrop-blur-sm transition hover:border-white/40 hover:bg-white/10"
                    >
                        {{ __('Log in to your shop') }}
                    </a>
                </div>
                <ul class="hero-rise mt-8 flex flex-wrap gap-x-5 gap-y-2 text-sm text-slate-300" style="animation-delay: 0.32s">
                    @foreach ($heroFeatures as $feature)
                        <li class="inline-flex items-center gap-2">
                            <svg class="size-3.5 text-blue-400" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                                <path d="M4.5 10.5l3.5 3.5 7.5-8" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                            {{ $feature }}
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="relative mx-auto h-[460px] w-full max-w-[460px]">
                <div aria-hidden="true" class="hero-spin absolute inset-6 rounded-full border border-dashed border-white/15"></div>
                <div aria-hidden="true" class="hero-spin absolute inset-16 rounded-full border border-white/10" style="animation-duration: 28s; animation-direction: reverse"></div>

                @foreach ($durations as $index => $duration)
                    <a
                        href="#pricing"
                        @class([
                            'hero-float absolute flex w-[230px] flex-col rounded-2xl border px-5 py-4 shadow-[0_20px_50px_-24px_rgba(0,0,0,0.7)] backdrop-blur-md',
                            'border-white/10 bg-white/10 text-white' => ! $duration['highlight'],
                            'border-brand/40 bg-brand text-white shadow-[0_24px_50px_-16px_rgba(37,99,235,0.7)]' => $duration['highlight'],
                        ])
                        style="animation-delay: {{ $index * 0.6 }}s; {{ ['top: 8%; left: 0;', 'top: 38%; right: 0;', 'bottom: 6%; left: 12%;'][$index] }}"
                    >
                        <span class="flex items-center justify-between gap-2 text-xs font-semibold tracking-wide uppercase {{ $duration['highlight'] ? 'text-blue-100' : 'text-slate-300' }}">
                            {{ $duration['label'] }}
                            @if ($duration['highlight'])
                                <span class="rounded-full bg-white/15 px-2 py-0.5 text-[10px]">{{ __('Best Value') }}</span>
                            @elseif ($duration['discount_label'])
                                <span class="text-emerald-300">{{ $duration['discount_label'] }}</span>
                            @endif
                        </span>
                        <span class="mt-2 text-3xl font-semibold tracking-tight">৳{{ number_format($duration['price']) }}</span>
                        @if ($duration['months'] > 1)
                            <span class="mt-1 text-xs {{ $duration['highlight'] ? 'text-blue-100' : 'text-slate-400' }}">
                                {{ __(':price / month', ['price' => '৳'.number_format($duration['per_month'], 2)]) }}
                            </span>
                        @endif
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    <section id="pricing" class="scroll-mt-[66px] bg-stone-50 py-20 sm:py-24">
        <div class="mx-auto max-w-[1240px] px-5 sm:px-8">
            <div class="mx-auto max-w-2xl text-center">
                <h2 class="text-3xl font-semibold tracking-[-0.8px] text-ink sm:text-4xl">{{ __('Simple, honest pricing') }}</h2>
                <p class="mt-3 text-base text-stone-600">{{ __('One unlimited plan. Choose monthly, 6-month, or yearly billing.') }}</p>
                <p class="mt-6 text-sm font-semibold text-ink">{{ __('All-in-One POS – Everything Unlimited') }}</p>
                <p class="mt-1 text-sm text-stone-500">{{ __('Every feature included below—no upgrades required.') }}</p>
            </div>

            <div class="mx-auto mt-14 grid max-w-6xl items-stretch gap-5 pt-3 lg:grid-cols-3">
                @foreach ($durations as $duration)
                    <article @class([
                        'relative flex flex-col rounded-2xl bg-white p-6 sm:p-7',
                        'border border-stone-200 shadow-sm' => ! $duration['highlight'],
                        'z-10 border-2 border-brand shadow-[0_24px_50px_-28px_rgba(37,99,235,0.55)] lg:-my-3' => $duration['highlight'],
                    ])>
                        @if ($duration['highlight'])
                            <span class="absolute -top-3 left-1/2 -translate-x-1/2 rounded-full bg-brand px-3 py-1 text-[11px] font-bold tracking-wide text-white uppercase">
                                {{ __('Best Value') }}
                            </span>
                        @endif

                        <p class="text-xs font-semibold tracking-wide text-stone-500 uppercase">{{ __('All-in-One POS') }}</p>
                        <div class="mt-2 flex items-center justify-between gap-3">
                            <h3 class="text-xl font-semibold text-ink">{{ $duration['label'] }}</h3>
                            @if ($duration['discount_label'])
                                <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">{{ $duration['discount_label'] }}</span>
                            @endif
                        </div>

                        <div class="mt-5 flex items-end gap-2">
                            <p class="text-4xl font-semibold tracking-tight text-ink">৳{{ number_format($duration['price']) }}</p>
                            @if ($duration['original'] > $duration['price'])
                                <p class="mb-1 text-sm text-stone-400 line-through">৳{{ number_format($duration['original']) }}</p>
                            @endif
                        </div>
                        <p class="mt-1 text-sm text-stone-500">
                            @if ($duration['months'] > 1)
                                {{ __(':price / month', ['price' => '৳'.number_format($duration['per_month'], 2)]) }}
                            @else
                                {{ $duration['label'] }}
                            @endif
                        </p>
                        @if ($duration['savings'] > 0)
                            <p class="mt-3 text-sm font-semibold text-emerald-700">
                                {{ __('You pay :price for :duration', [
                                    'price' => '৳'.number_format($duration['price']),
                                    'duration' => $duration['label'],
                                ]) }}
                                · {{ __('Save :amount', ['amount' => '৳'.number_format($duration['savings'])]) }}
                            </p>
                        @else
                            <p class="mt-3 text-sm text-stone-500">{{ __('Every feature included below—no upgrades required.') }}</p>
                        @endif

                        <div class="my-5 h-px bg-stone-200"></div>
                        <p class="text-xs font-semibold tracking-wide text-stone-500 uppercase">{{ __('Everything included') }}</p>
                        <ul class="mt-3 space-y-2.5">
                            @foreach ($cardFeatures as $feature)
                                <li class="flex items-start gap-2.5 text-sm text-stone-700">
                                    <svg class="mt-0.5 size-4 shrink-0 text-brand" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                        <path d="M4.5 10.5l3.5 3.5 7.5-8" stroke-linecap="round" stroke-linejoin="round" />
                                    </svg>
                                    <span>{{ $feature }}</span>
                                </li>
                            @endforeach
                        </ul>

                        <a
                            href="{{ $duration['whatsapp'] }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            @class([
                                'mt-6 flex h-12 items-center justify-center rounded-xl text-sm font-semibold transition',
                                'bg-brand text-white shadow-[0_8px_24px_rgba(37,99,235,0.28)] hover:bg-blue-700' => $duration['highlight'],
                                'border-[1.5px] border-stone-300 text-ink hover:border-brand hover:text-brand' => ! $duration['highlight'],
                            ])
                        >
                            {{ __('Subscribe on WhatsApp') }}
                        </a>
                    </article>
                @endforeach
            </div>
            <p class="mt-8 text-center text-sm text-stone-600">
                {{ __('Pay on WhatsApp for now (:number). You can cancel anytime. Payments are not refunded. Online payment may be added later.', ['number' => $whatsappNumber]) }}
            </p>
        </div>
    </section>

    <section id="features" class="scroll-mt-[66px] bg-white py-20 sm:py-24">
        <div class="mx-auto max-w-[1240px] px-5 sm:px-8">
            <div class="max-w-2xl">
                <h2 class="text-3xl font-semibold tracking-[-0.8px] text-ink sm:text-4xl">{{ __('Everything included') }}</h2>
                <p class="mt-3 text-base text-stone-600">{{ __('No modules to buy later—the full platform is in your subscription.') }}</p>
            </div>
            <ul class="mt-10 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($features as $feature)
                    <li class="flex items-center gap-3 rounded-xl border border-stone-200 bg-white px-4 py-3.5 text-sm font-medium text-stone-800">
                        <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-blue-50 text-brand">
                            <svg class="size-3.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                                <path d="M4.5 10.5l3.5 3.5 7.5-8" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </span>
                        {{ $feature }}
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    <section id="why-us" class="scroll-mt-[66px] border-t border-stone-200 bg-stone-50 py-20 sm:py-24">
        <div class="mx-auto max-w-[1240px] px-5 sm:px-8">
            <div class="max-w-2xl">
                <h2 class="text-3xl font-semibold tracking-[-0.8px] text-ink sm:text-4xl">{{ __('Why choose this POS?') }}</h2>
                <p class="mt-3 text-base text-stone-600">{{ __('Purpose-built for Bangladeshi retailers who need depth without complexity.') }}</p>
            </div>
            <div class="mt-12 grid gap-4 sm:grid-cols-2">
                @foreach ($reasons as $reason)
                    <article class="rounded-2xl border border-stone-200 bg-white p-6 sm:p-8">
                        <div class="mb-4 h-1 w-10 rounded-full bg-brand"></div>
                        <h3 class="text-lg font-semibold text-ink">{{ $reason['title'] }}</h3>
                        <p class="mt-2 text-sm leading-6 text-stone-600">{{ $reason['body'] }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section id="faq" class="scroll-mt-[66px] bg-white py-20 sm:py-24">
        <div class="mx-auto max-w-3xl px-5 sm:px-8">
            <h2 class="text-3xl font-semibold tracking-[-0.8px] text-ink sm:text-4xl">{{ __('Frequently asked questions') }}</h2>
            <p class="mt-3 text-base text-stone-600">{{ __('Subscription, renewal, payment, and cancellation.') }}</p>
            <div class="mt-8 divide-y divide-stone-200 border-y border-stone-200">
                @foreach ($faqs as $index => $faq)
                    <details class="group" @if ($index === 0) open @endif>
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-6 py-5 text-[15px] font-semibold text-ink marker:content-none [&::-webkit-details-marker]:hidden">
                            {{ $faq['question'] }}
                            <svg class="size-4 shrink-0 text-stone-400 transition group-open:rotate-180" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                            </svg>
                        </summary>
                        <p class="max-w-2xl pb-5 text-sm leading-6 text-stone-600">{{ $faq['answer'] }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>

    <section class="bg-ink">
        <div class="mx-auto flex max-w-[1240px] flex-col items-start justify-between gap-6 px-5 py-14 sm:px-8 md:flex-row md:items-center">
            <div>
                <h2 class="text-2xl font-semibold tracking-tight text-white sm:text-3xl">{{ __('All-in-One POS – Everything Unlimited') }}</h2>
                <p class="mt-2 text-sm text-slate-400">{{ __('One plan. Every feature. Grow without limits.') }}</p>
            </div>
            <a
                href="{{ $subscribeUrl }}"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex h-12 items-center justify-center rounded-xl bg-brand px-6 text-sm font-semibold text-white transition hover:bg-blue-700"
            >
                {{ __('Subscribe on WhatsApp') }}
            </a>
        </div>
    </section>

    @include('partials.whatsapp-support')
@endsection