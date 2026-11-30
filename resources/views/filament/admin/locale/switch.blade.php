{{-- Français / English switch at the top of LocaleFields; every switch on the page shares $store.formLocale. --}}
<div class="dq-locale-switch-row">
    <div role="radiogroup" aria-label="{{ __('Content language') }}" class="dq-locale-switch">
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
</div>
