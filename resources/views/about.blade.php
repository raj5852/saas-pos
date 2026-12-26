@extends('layouts.marketing')

@section('content')
    @php
        $whatsappUrl = 'https://wa.me/8801316288272?text=' . rawurlencode('Hello, I want to subscribe.');
        $pillars = [
            [
                'title' => 'Built for retail & wholesale',
                'body' => 'Track sales, purchases, stock, customer and supplier dues, returns, expenses, and bank accounts in one shop panel.',
            ],
            [
                'title' => 'One plan, full platform',
                'body' => 'There are no feature tiers or per-seat fees. Every tool on the home page is included in your subscription.',
            ],
            [
                'title' => 'Your team, your rules',
                'body' => 'Assign roles to staff so each person sees only what they need. The panel works in English and Bangla.',
            ],
        ];
        $steps = [
            'Message us on WhatsApp and tell us which plan you want (monthly, 6-month, or yearly).',
            'We confirm the price and collect the subscription fee on WhatsApp. There is no online checkout on this website yet.',
            'We activate your shop. You sign in, set up products, and start selling.',
            'Before your end date, renew on WhatsApp to keep the panel open.',
        ];
    @endphp

    <section class="relative overflow-hidden bg-ink">
        <div
            aria-hidden="true"
            class="pointer-events-none absolute inset-0"
            style="background-image: linear-gradient(to right, rgba(148,163,184,0.07) 1px, transparent 1px), linear-gradient(to bottom, rgba(148,163,184,0.07) 1px, transparent 1px); background-size: 56px 56px;"
        ></div>
        <div aria-hidden="true" class="pointer-events-none absolute -top-20 right-[12%] size-[360px] rounded-full bg-brand/25 blur-3xl"></div>

        <div class="relative mx-auto max-w-[1240px] px-5 py-16 sm:px-8 sm:py-20 lg:py-24">
            <div class="max-w-2xl">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-2 text-sm font-medium text-slate-400 transition hover:text-white">
                    <svg class="size-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M12.5 15l-5-5 5-5" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                    Home
                </a>
                <p class="mt-8 inline-flex items-center gap-2 rounded-full border border-blue-400/30 bg-blue-400/10 px-3.5 py-1.5 text-xs font-bold tracking-[0.14em] text-blue-200 uppercase">
                    <img src="{{ asset('images/logo.jpg') }}" alt="" class="size-5 rounded object-contain bg-white" width="20" height="20">
                    {{ config('app.name') }}
                </p>
                <h1 class="mt-6 text-[2.35rem] font-semibold leading-[1.12] tracking-[-0.04em] text-white sm:text-5xl sm:leading-[1.08]">
                    About us
                </h1>
                <p class="mt-5 max-w-xl text-base leading-7 text-slate-400 sm:text-lg">
                    {{ config('app.name') }} is point-of-sale software for shops in Bangladesh. We help owners run sales, stock, purchases, and accounts from one place—without buying modules later.
                </p>
                <p class="mt-4 max-w-xl text-sm leading-6 text-slate-500">
                    Developed and operated by
                    <a href="https://esolutionbangla.com/" target="_blank" rel="noopener noreferrer" class="font-medium text-slate-300 transition hover:text-white">ESolution Bd</a>.
                </p>
                <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                    <a
                        href="{{ $whatsappUrl }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex h-12 items-center justify-center rounded-xl bg-brand px-6 text-sm font-semibold text-white shadow-[0_10px_30px_-8px_rgba(37,99,235,0.8)] transition hover:bg-blue-500"
                    >
                        Subscribe on WhatsApp
                    </a>
                    <a
                        href="{{ route('home') }}#pricing"
                        class="inline-flex h-12 items-center justify-center rounded-xl border border-white/15 bg-white/5 px-6 text-sm font-semibold text-white transition hover:border-white/40 hover:bg-white/10"
                    >
                        View pricing
                    </a>
                </div>
            </div>
        </div>
    </section>

    <section class="border-b border-stone-200 bg-white py-16 sm:py-20">
        <div class="mx-auto max-w-[1240px] px-5 sm:px-8">
            <div class="mx-auto max-w-2xl text-center">
                <h2 class="text-3xl font-semibold tracking-[-0.8px] text-ink sm:text-4xl">What we offer</h2>
                <p class="mt-3 text-base text-stone-600">
                    A complete shop back office, not a stripped-down demo. You get the same tools whether you bill monthly or yearly.
                </p>
            </div>
            <div class="mt-12 grid gap-4 sm:grid-cols-3">
                @foreach ($pillars as $pillar)
                    <article class="rounded-2xl border border-stone-200 bg-stone-50 p-6 sm:p-8">
                        <div class="mb-4 h-1 w-10 rounded-full bg-brand"></div>
                        <h3 class="text-lg font-semibold text-ink">{{ $pillar['title'] }}</h3>
                        <p class="mt-2 text-sm leading-6 text-stone-600">{{ $pillar['body'] }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="bg-stone-50 py-16 sm:py-20">
        <div class="mx-auto max-w-[1240px] px-5 sm:px-8">
            <div class="grid gap-12 lg:grid-cols-[minmax(0,1fr)_minmax(0,420px)] lg:items-start">
                <div>
                    <h2 class="text-3xl font-semibold tracking-[-0.8px] text-ink sm:text-4xl">How subscription works</h2>
                    <p class="mt-3 max-w-xl text-base text-stone-600">
                        There is no online checkout on this website yet. We handle new shops and renewals on WhatsApp. Online payment may be added later.
                    </p>
                    <ol class="mt-8 space-y-5">
                        @foreach ($steps as $index => $step)
                            <li class="flex gap-4">
                                <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-brand text-sm font-bold text-white">{{ $index + 1 }}</span>
                                <p class="pt-1.5 text-[15px] leading-6 text-stone-700">{{ $step }}</p>
                            </li>
                        @endforeach
                    </ol>
                </div>

                <aside class="rounded-2xl border border-stone-200 bg-white p-6 shadow-sm sm:p-8">
                    <h3 class="text-lg font-semibold text-ink">Important policies</h3>
                    <ul class="mt-5 space-y-4 text-sm leading-6 text-stone-700">
                        <li class="flex gap-3">
                            <svg class="mt-0.5 size-4 shrink-0 text-brand" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path d="M4.5 10.5l3.5 3.5 7.5-8" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                            <span>Subscription payment is collected on WhatsApp for now.</span>
                        </li>
                        <li class="flex gap-3">
                            <svg class="mt-0.5 size-4 shrink-0 text-brand" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path d="M4.5 10.5l3.5 3.5 7.5-8" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                            <span>You can cancel at any time. Money already paid is not refunded.</span>
                        </li>
                        <li class="flex gap-3">
                            <svg class="mt-0.5 size-4 shrink-0 text-brand" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path d="M4.5 10.5l3.5 3.5 7.5-8" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                            <span>After the subscription end date, the shop panel stays closed until you renew.</span>
                        </li>
                    </ul>
                    <a
                        href="{{ route('privacy') }}"
                        class="mt-6 inline-flex text-sm font-semibold text-brand hover:text-blue-700"
                    >Read our Privacy Policy</a>
                    <div class="mt-8 rounded-xl bg-stone-50 p-4">
                        <p class="text-xs font-semibold tracking-wide text-stone-500 uppercase">WhatsApp</p>
                        <a
                            href="{{ $whatsappUrl }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="mt-1 block text-lg font-semibold text-ink hover:text-brand"
                        >+8801316288272</a>
                    </div>
                </aside>
            </div>
        </div>
    </section>

    <section class="bg-ink">
        <div class="mx-auto flex max-w-[1240px] flex-col items-start justify-between gap-6 px-5 py-14 sm:px-8 md:flex-row md:items-center">
            <div>
                <h2 class="text-2xl font-semibold tracking-tight text-white sm:text-3xl">Ready to open your shop?</h2>
                <p class="mt-2 text-sm text-slate-400">Message us on WhatsApp to subscribe or ask a question.</p>
            </div>
            <a
                href="{{ $whatsappUrl }}"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex h-12 items-center justify-center rounded-xl bg-brand px-6 text-sm font-semibold text-white transition hover:bg-blue-700"
            >Subscribe on WhatsApp</a>
        </div>
    </section>
@endsection