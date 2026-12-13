@php
    $whatsappNumber = '8801316288272';
    $defaultMessage = __('Hi, I need help with SaaS POS.');
@endphp

<div
    class="fixed right-5 bottom-5 z-50 flex flex-col items-end gap-3"
    data-whatsapp-support
    data-whatsapp-number="{{ $whatsappNumber }}"
    data-default-message="{{ $defaultMessage }}"
>
    <div
        id="whatsapp-support-panel"
        data-whatsapp-panel
        class="hidden w-[min(calc(100vw-2.5rem),22rem)]"
        role="dialog"
        aria-labelledby="whatsapp-support-title"
        aria-hidden="true"
    >
        <div class="overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-2xl shadow-stone-900/15">
            <div class="flex items-start justify-between gap-3 bg-[#128C7E] px-4 py-3.5 text-white">
                <div>
                    <p id="whatsapp-support-title" class="text-sm font-semibold">{{ __('WhatsApp support') }}</p>
                    <p class="mt-0.5 text-xs text-emerald-50/90">{{ __('Message us on WhatsApp—we usually reply quickly.') }}</p>
                </div>
                <button
                    type="button"
                    data-whatsapp-close
                    class="flex size-8 shrink-0 items-center justify-center rounded-lg text-white/90 transition hover:bg-white/15 hover:text-white"
                    aria-label="{{ __('Close') }}"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M6 6l12 12M18 6L6 18" stroke-linecap="round" />
                    </svg>
                </button>
            </div>

            <div class="space-y-4 p-4">
                <div>
                    <p class="text-xs font-semibold tracking-wide text-stone-500 uppercase">{{ __('Quick topics') }}</p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        <button
                            type="button"
                            data-whatsapp-topic="{{ __('Hi, I need help with a subscription.') }}"
                            class="rounded-full border border-stone-200 bg-stone-50 px-3 py-1.5 text-xs font-medium text-stone-700 transition hover:border-[#25D366]/40 hover:bg-emerald-50 hover:text-ink"
                        >{{ __('Subscription & pricing') }}</button>
                        <button
                            type="button"
                            data-whatsapp-topic="{{ __('Hi, I need help logging in to my shop.') }}"
                            class="rounded-full border border-stone-200 bg-stone-50 px-3 py-1.5 text-xs font-medium text-stone-700 transition hover:border-[#25D366]/40 hover:bg-emerald-50 hover:text-ink"
                        >{{ __('Login or account') }}</button>
                        <button
                            type="button"
                            data-whatsapp-topic="{{ __('Hi, I need technical support with the POS.') }}"
                            class="rounded-full border border-stone-200 bg-stone-50 px-3 py-1.5 text-xs font-medium text-stone-700 transition hover:border-[#25D366]/40 hover:bg-emerald-50 hover:text-ink"
                        >{{ __('Technical help') }}</button>
                    </div>
                </div>

                <div>
                    <label for="whatsapp-support-message" class="text-xs font-semibold tracking-wide text-stone-500 uppercase">{{ __('Your message') }}</label>
                    <textarea
                        id="whatsapp-support-message"
                        data-whatsapp-message
                        rows="3"
                        class="mt-2 w-full resize-none rounded-xl border border-stone-200 px-3 py-2.5 text-sm text-ink outline-none ring-[#25D366]/30 placeholder:text-stone-400 focus:border-[#25D366] focus:ring-2"
                        placeholder="{{ __('Write your message…') }}"
                    >{{ $defaultMessage }}</textarea>
                </div>

                <a
                    data-whatsapp-send
                    href="https://wa.me/{{ $whatsappNumber }}?text={{ rawurlencode($defaultMessage) }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="flex h-11 items-center justify-center gap-2 rounded-xl bg-[#25D366] text-sm font-semibold text-white shadow-[0_8px_24px_-8px_rgba(37,211,102,0.8)] transition hover:bg-[#20BD5A]"
                >
                    <svg class="size-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.435 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
                    </svg>
                    {{ __('Send on WhatsApp') }}
                </a>
            </div>
        </div>
    </div>

    <button
        type="button"
        data-whatsapp-toggle
        class="flex size-14 items-center justify-center rounded-full bg-[#25D366] text-white shadow-[0_12px_32px_-8px_rgba(37,211,102,0.75)] ring-4 ring-white transition hover:bg-[#20BD5A] hover:scale-105 active:scale-95"
        aria-expanded="false"
        aria-controls="whatsapp-support-panel"
        aria-label="{{ __('Open WhatsApp support') }}"
    >
        <svg class="size-7" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.435 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
        </svg>
    </button>
</div>