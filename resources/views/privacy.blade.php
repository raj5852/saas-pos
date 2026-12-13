@extends('layouts.marketing')

@section('content')
    <article class="mx-auto max-w-3xl px-5 py-16 sm:px-8 sm:py-20">
        <p class="text-sm font-semibold text-brand">{{ config('app.name') }}</p>
        <h1 class="mt-3 text-3xl font-semibold tracking-tight text-ink sm:text-4xl">Privacy Policy</h1>
        <p class="mt-3 text-sm text-stone-500">Last updated 11 December 2026</p>
        <div class="mt-8 space-y-8 text-[15px] leading-7 text-stone-700">
            <p>This policy describes what {{ config('app.name') }} stores when a shop uses the software.</p>

            <section>
                <h2 class="text-lg font-semibold text-ink">Shop records</h2>
                <p class="mt-2">
                    When a shop is set up, we store the sign-in account, the shop settings, and the records entered in the panel. That includes products, stock, sales, purchases, customers, suppliers, payments, expenses, returns, and staff roles. Those records are used to run that shop’s panel.
                </p>
            </section>

            <section>
                <h2 class="text-lg font-semibold text-ink">Subscription</h2>
                <p class="mt-2">
                    There is no card payment on this website. Subscription payment is arranged on WhatsApp for now. WhatsApp is a separate service with its own privacy policy. We store the shop’s subscription end date so the panel can stay open through that date and close after it.
                </p>
                <p class="mt-2">You can cancel at any time. Money already paid is not refunded. Cancelling does not by itself delete the shop’s records.</p>
            </section>

            <section>
                <h2 class="text-lg font-semibold text-ink">Sign-in and language</h2>
                <p class="mt-2">
                    The site uses a session cookie to keep you signed in and to remember the language chosen on the public pages, English or Bangla.
                </p>
            </section>

            <section>
                <h2 class="text-lg font-semibold text-ink">Sharing</h2>
                <p class="mt-2">
                    We do not sell shop data and we do not share it with advertisers. People in a shop see only what their role allows inside that shop.
                </p>
            </section>

            <section>
                <h2 class="text-lg font-semibold text-ink">Contact</h2>
                <p class="mt-2">
                    Questions about this policy:
                    <a href="https://wa.me/8801316288272" target="_blank" rel="noopener noreferrer" class="font-semibold text-ink underline decoration-stone-300 underline-offset-2 hover:decoration-ink">WhatsApp +8801316288272</a>
                </p>
            </section>
        </div>
    </article>
@endsection
