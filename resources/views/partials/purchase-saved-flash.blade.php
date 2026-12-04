@if (filled(session($savedFlash ?? 'purchase_saved')))
    <div
        id="purchase-saved-toast"
        class="print:hidden fixed top-4 right-4 z-50 max-w-sm translate-x-0 opacity-100 transition duration-300 ease-out"
        role="status"
        aria-live="polite"
    >
        <div class="flex items-start gap-3 rounded-xl border border-emerald-200/80 bg-white px-4 py-3 shadow-lg ring-1 ring-black/5">
            <div class="flex size-9 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-emerald-600">
                <svg class="size-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
            </div>
            <div class="min-w-0 flex-1 pt-0.5">
                <p class="text-sm font-semibold text-stone-900">{{ __('Success') }}</p>
                <p class="mt-0.5 text-sm text-stone-600">{{ session($savedFlash ?? 'purchase_saved') }}</p>
            </div>
            <button
                type="button"
                data-toast-dismiss
                class="shrink-0 rounded-md p-1 text-stone-400 transition hover:bg-stone-100 hover:text-stone-600"
                aria-label="{{ __('Dismiss') }}"
            >
                <svg class="size-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    </div>
    <script>
        (function () {
            const toast = document.getElementById('purchase-saved-toast');

            if (!toast) {
                return;
            }

            const hide = function () {
                toast.classList.add('pointer-events-none', 'translate-x-4', 'opacity-0');

                window.setTimeout(function () {
                    toast.remove();
                }, 300);
            };

            toast.querySelector('[data-toast-dismiss]')?.addEventListener('click', hide);

            window.setTimeout(hide, 5000);
        })();
    </script>
@endif