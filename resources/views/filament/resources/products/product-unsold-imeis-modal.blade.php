@if (count($imeis) === 0)
    <p class="text-sm text-gray-600 dark:text-gray-300">
        —
    </p>
@else
    <ul class="max-h-96 space-y-1 overflow-y-auto text-sm text-gray-800 dark:text-gray-100">
        @foreach ($imeis as $imei)
            <li class="rounded border border-gray-200 px-3 py-2 dark:border-white/10">
                {{ $imei }}
            </li>
        @endforeach
    </ul>
@endif