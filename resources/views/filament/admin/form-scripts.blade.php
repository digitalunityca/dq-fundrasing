{{-- The language shown by LocaleFields (French first on every page), and focus on the first invalid field after a failed save. --}}
<script>
    document.addEventListener('alpine:init', () => {
        window.Alpine.store('formLocale', { current: @js(\App\Enums\Locale::French->value) })
    })

    // Filament opens the tab (and language) holding the first error and scrolls to it; then put the cursor there.
    window.addEventListener('form-validation-error', () => {
        setTimeout(() => {
            document
                .querySelector('[data-validation-error]')
                ?.closest('[data-field-wrapper]')
                ?.querySelector('input:not([type=hidden]), textarea, select, [contenteditable=true]')
                ?.focus({ preventScroll: true })
        }, 450)
    })
</script>
