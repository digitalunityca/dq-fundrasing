{{-- The language shown by LocaleFields (French first on every page), server-side validation only, and focus on the first invalid field after a failed save. --}}
<script>
    document.addEventListener('alpine:init', () => {
        window.Alpine.store('formLocale', { current: @js(\App\Enums\Locale::French->value) })
    })

    // Skip the browser's own checks (English bubbles, one field at a time, no tab badges):
    // the server validates everything at once, in the user's language, and counts errors per tab.
    // Pressing Enter in a field also "clicks" the form's submit button, so this covers both.
    document.addEventListener('click', (event) => {
        const form = event.target.closest?.('button[type=submit], input[type=submit]')?.form

        if (form) {
            form.noValidate = true
        }
    }, true)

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
