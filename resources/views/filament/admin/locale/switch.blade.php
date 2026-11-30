{{-- Français / English switch in the page header, shown only on pages with LocaleFields. --}}
<div
    x-data="{ shown: false }"
    x-init="shown = document.querySelector('[data-form-locale]') !== null"
    x-show="shown"
    x-cloak
    role="radiogroup"
    aria-label="{{ __('Content language') }}"
    class="dq-locale-switch"
>
    @foreach (\App\Enums\Locale::cases() as $locale)
        <button
            type="button"
            role="radio"
            x-on:click="$store.formLocale.current = @js($locale->value)"
            x-bind:aria-checked="$store.formLocale.current === @js($locale->value)"
            x-bind:class="{ 'dq-locale-switch-active': $store.formLocale.current === @js($locale->value) }"
        >
            <span class="dq-locale-switch-code">{{ strtoupper($locale->value) }}</span>
            {{ $locale->getLabel() }}
        </button>
    @endforeach
</div>
