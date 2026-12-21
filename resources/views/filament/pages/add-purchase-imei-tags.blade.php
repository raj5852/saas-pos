<div class="w-full min-w-0 space-y-1.5">
    <p class="text-center text-xs font-semibold text-gray-700 dark:text-gray-200">
        <span x-text="(Array.isArray(line.imeis) ? line.imeis.length : 0) + ' ' + (line.main_unit_name || '')"></span>
    </p>
    <div
        class="rounded-md border border-gray-300 bg-white p-1.5 shadow-sm focus-within:border-brand focus-within:ring-1 focus-within:ring-brand dark:border-white/10 dark:bg-gray-900"
    >
        <div class="flex max-h-28 flex-wrap gap-1 overflow-y-auto">
            <template x-for="imei in (line.imeis || [])" :key="imei">
                <span class="inline-flex max-w-full items-center gap-1 rounded bg-brand/15 px-1.5 py-0.5 text-[11px] font-medium text-brand-ink dark:text-brand-soft">
                    <span class="truncate" x-text="imei"></span>
                    <button
                        type="button"
                        class="shrink-0 text-gray-500 hover:text-red-600 dark:text-gray-400 dark:hover:text-red-400"
                        x-on:click="removeImei(index, imei)"
                        aria-label="{{ __('Remove IMEI') }}"
                    >
                        &times;
                    </button>
                </span>
            </template>
        </div>
        <input
            type="text"
            inputmode="numeric"
            maxlength="20"
            autocomplete="off"
            class="mt-1 block w-full min-w-0 border-0 bg-transparent px-1 py-1 text-sm text-gray-900 placeholder:text-gray-400 focus:outline-none dark:text-white"
            placeholder="{{ __('IMEI') }}"
            x-bind:data-imei-input="index"
            x-bind:value="imeiDraft[index] ?? ''"
            x-on:input="imeiDraft[index] = $event.target.value.replace(/\D+/g, '').slice(0, 20)"
            x-on:keydown.enter.prevent="commitImeiDraft(index)"
            x-on:keydown.comma.prevent="commitImeiDraft(index)"
            x-on:blur="commitImeiDraft(index)"
            x-on:paste.prevent="pasteImeis(index, $event)"
        />
    </div>
    <div class="flex items-start justify-between gap-2 text-[10px] text-gray-500 dark:text-gray-400">
        <span>{{ __('Enter, comma, or paste to add') }}</span>
        <span x-text="((line.imeis || []).length) + '/500'"></span>
    </div>
    <p
        class="text-[11px] text-red-600 dark:text-red-400"
        x-show="imeiError[index]"
        x-cloak
        x-text="imeiError[index]"
    ></p>
</div>
