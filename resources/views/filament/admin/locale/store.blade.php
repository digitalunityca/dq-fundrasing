{{-- The language shown by LocaleFields; French first on every page. --}}
<script>
    document.addEventListener('alpine:init', () => {
        window.Alpine.store('formLocale', { current: @js(\App\Enums\Locale::French->value) })
    })
</script>
