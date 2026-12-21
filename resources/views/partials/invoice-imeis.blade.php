@if (! empty($line['imeis']))
    <p class="mt-1 text-xs text-stone-500">{{ __('IMEI') }}: {{ implode(', ', $line['imeis']) }}</p>
@endif
