{{--
    Google address search for the store form. Picking a suggestion fills the
    street address, city, province and postal code fields next to it; they
    stay editable. Uses Places API (New) with the browser key from
    services.google.maps_browser_key.
--}}
@php
    $containerPath = (string) str($getStatePath())->beforeLast('.');
@endphp

<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div
        wire:ignore
        x-data="{
            async init() {
                if (! window.google?.maps?.importLibrary) {
                    ((g) => { var h, a, k, p = 'The Google Maps JavaScript API', c = 'google', l = 'importLibrary', q = '__ib__', m = document, b = window; b = b[c] || (b[c] = {}); var d = b.maps || (b.maps = {}), r = new Set(), e = new URLSearchParams(), u = () => h || (h = new Promise(async (f, n) => { await (a = m.createElement('script')); e.set('libraries', [...r] + ''); for (k in g) e.set(k.replace(/[A-Z]/g, (t) => '_' + t[0].toLowerCase()), g[k]); e.set('callback', c + '.maps.' + q); a.src = `https://maps.${c}apis.com/maps/api/js?` + e; d[q] = f; a.onerror = () => (h = n(Error(p + ' could not load.'))); a.nonce = m.querySelector('script[nonce]')?.nonce || ''; m.head.append(a) })); d[l] ? console.warn(p + ' only loads once. Ignoring:', g) : (d[l] = (f, ...n) => r.add(f) && u().then(() => d[l](f, ...n))) })({ key: @js($apiKey), v: 'weekly', language: @js(app()->getLocale()), region: 'CA' })
                }

                const { PlaceAutocompleteElement } = await google.maps.importLibrary('places')
                const search = new PlaceAutocompleteElement({ includedRegionCodes: ['ca'] })
                search.setAttribute('placeholder', @js(__('Start typing the store address…')));
                this.$refs.search.appendChild(search)

                search.addEventListener('gmp-select', async ({ placePrediction }) => {
                    const place = placePrediction.toPlace()
                    await place.fetchFields({ fields: ['addressComponents'] })

                    const part = (type, short = false) => {
                        const component = place.addressComponents.find((c) => c.types.includes(type))

                        return component ? (short ? component.shortText : component.longText) : ''
                    }

                    const base = @js($containerPath);
                    this.$wire.$set(`${base}.address`, [part('street_number'), part('route')].filter(Boolean).join(' '), false)
                    this.$wire.$set(`${base}.city`, part('locality') || part('sublocality') || part('administrative_area_level_3'), false)
                    this.$wire.$set(`${base}.postal_code`, part('postal_code'), false)
                    this.$wire.$set(`${base}.province`, part('administrative_area_level_1', true))
                })
            },
        }"
        class="dq-address-search"
    >
        <div x-ref="search"></div>
    </div>
</x-dynamic-component>
