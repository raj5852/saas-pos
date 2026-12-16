<div class="flex flex-col gap-3 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 sm:flex-row sm:items-center sm:justify-between dark:border-amber-400/40 dark:bg-amber-400/10">
    <p class="text-sm font-medium text-amber-950 dark:text-amber-100">{{ $this->message() }}</p>
    <a
        href="{{ $this->renewUrl() }}"
        target="_blank"
        rel="noopener noreferrer"
        class="inline-flex h-9 shrink-0 items-center justify-center rounded-lg bg-[#25D366] px-3 text-sm font-semibold text-white transition hover:bg-[#1ebe5d]"
    >{{ __('Renew on WhatsApp') }}</a>
</div>
