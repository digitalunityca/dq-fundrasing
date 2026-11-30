{{--
    Cloudflare Turnstile widget of a Filament form. The token goes into the
    field's state; a `turnstile-reset` event clears the widget for a new try.
--}}
<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div
        wire:ignore
        x-data="{
            id: null,
            render() {
                if (this.id !== null || ! window.turnstile) { return; }
                this.id = turnstile.render(this.$refs.widget, {
                    sitekey: @js(config('services.turnstile.site_key')),
                    language: @js(app()->getLocale()),
                    callback: (token) => $wire.set(@js($getStatePath()), token, false),
                    'expired-callback': () => $wire.set(@js($getStatePath()), null, false),
                });
            },
        }"
        x-init="render(); window.addEventListener('turnstile-ready', () => render(), { once: true })"
        x-on:turnstile-reset.window="id !== null && turnstile.reset(id)"
    >
        <div x-ref="widget"></div>
    </div>

    <script>window.onTurnstileLoad = () => window.dispatchEvent(new Event('turnstile-ready'));</script>
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&onload=onTurnstileLoad" async defer></script>
</x-dynamic-component>
