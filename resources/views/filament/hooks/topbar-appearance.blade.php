@php
    use App\Enums\PanelColor;
    use App\Enums\ShopLocale;
    use App\Models\Setting;

    $locale = Setting::locale();
    $color = Setting::currentPanelColor();
@endphp

<div class="fi-topbar-appearance">
    <form method="POST" action="{{ route('shop.appearance') }}">
        @csrf
        <span class="fi-topbar-appearance-label">{{ __('Language') }}</span>
        <x-filament::input.select
            name="locale"
            :aria-label="__('Language')"
            onchange="this.form.requestSubmit()"
        >
            @foreach (ShopLocale::cases() as $option)
                <option value="{{ $option->value }}" @selected($locale === $option->value)>{{ $option->getLabel() }}</option>
            @endforeach
        </x-filament::input.select>
    </form>

    <form method="POST" action="{{ route('shop.appearance') }}">
        @csrf
        <span class="fi-topbar-appearance-label">{{ __('Panel color') }}</span>
        <span
            class="fi-topbar-appearance-swatch"
            style="background-color: {{ $color->palette()[500] }}"
            aria-hidden="true"
        ></span>
        <x-filament::input.select
            name="primary_color"
            :aria-label="__('Panel color')"
            onchange="this.form.requestSubmit()"
        >
            @foreach (PanelColor::cases() as $option)
                <option value="{{ $option->value }}" @selected($color === $option)>{{ $option->getLabel() }}</option>
            @endforeach
        </x-filament::input.select>
    </form>
</div>
