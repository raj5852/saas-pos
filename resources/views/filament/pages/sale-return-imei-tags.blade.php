<div class="w-full min-w-0 space-y-1.5">
    <p class="text-xs font-medium tracking-wide text-zinc-500 uppercase">{{ __('IMEI') }}</p>
    <div class="flex max-h-28 flex-wrap gap-1 overflow-y-auto">
        <template x-for="imei in (line.soldImeis || [])" :key="imei">
            <label class="inline-flex max-w-full items-center gap-1 rounded bg-zinc-100 px-1.5 py-0.5 text-[11px] font-medium text-zinc-800 dark:bg-zinc-800 dark:text-zinc-100">
                <input
                    type="checkbox"
                    class="size-3.5"
                    x-bind:checked="(line.selectedImeis || []).includes(imei)"
                    x-on:change="toggleReturnImei(line, imei)"
                />
                <span class="truncate" x-text="imei"></span>
            </label>
        </template>
    </div>
    <p class="text-[10px] text-zinc-500" x-text="((line.selectedImeis || []).length) + '/' + ((line.soldImeis || []).length)"></p>
</div>
