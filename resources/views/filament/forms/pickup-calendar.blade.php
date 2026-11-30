{{--
    Pickup date of the production list: a month calendar where the days with
    paid orders to pick up at the selected store are tinted orange, with
    their number of orders, and the order and cake counts on hover.
    Re-created when the store changes (wire:key), since the days differ.
--}}
@php
    $locale = app()->getLocale();
    $weekdays = $locale === 'fr' ? ['L', 'M', 'M', 'J', 'V', 'S', 'D'] : ['M', 'T', 'W', 'T', 'F', 'S', 'S'];
    $months = collect(range(1, 12))->map(fn (int $month): string => ucfirst(\Illuminate\Support\Carbon::create(2000, $month, 1)->locale($locale)->translatedFormat('F')))->all();
@endphp

<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div
        wire:key="pickup-calendar-{{ $storeId }}"
        x-data="{
            state: $wire.{{ $applyStateBindingModifiers("\$entangle('{$getStatePath()}')") }},
            days: @js($pickupDays),
            months: @js($months),
            today: @js(today()->toDateString()),
            open: false,
            year: null,
            month: null,
            labels: {
                orders: @js(__(':count order|:count orders')),
                cakes: @js(__(':count cake|:count cakes')),
                none: @js(__('No order to pick up')),
            },
            init() {
                const [y, m] = (this.state || this.today).split('-').map(Number)
                this.year = y
                this.month = m - 1
            },
            iso(y, m, d) {
                return `${y}-${String(m + 1).padStart(2, '0')}-${String(d).padStart(2, '0')}`
            },
            get cells() {
                const offset = (new Date(this.year, this.month, 1).getDay() + 6) % 7
                const length = new Date(this.year, this.month + 1, 0).getDate()

                return [...Array(offset).fill(null), ...Array.from({ length }, (_, i) => this.iso(this.year, this.month, i + 1))]
            },
            shift(by) {
                const date = new Date(this.year, this.month + by, 1)
                this.year = date.getFullYear()
                this.month = date.getMonth()
            },
            plural(template, count) {
                const [one, many] = template.split('|')

                return (count > 1 ? many : one).replace(':count', count)
            },
            hint(day) {
                const info = this.days[day]

                return info ? `${this.plural(this.labels.orders, info.orders)} · ${this.plural(this.labels.cakes, info.cakes)}` : this.labels.none
            },
            display() {
                if (! this.state) return ''
                const [y, m, d] = this.state.split('-')

                return `${d}/${m}/${y}`
            },
            pick(day) {
                this.state = day
                this.open = false
            },
        }"
        x-on:keydown.escape="open = false"
        x-on:click.outside="open = false"
        class="relative"
    >
        <button
            type="button"
            x-on:click="open = ! open"
            class="fi-input-wrp flex w-full items-center justify-between gap-3 rounded-lg bg-white px-3 py-2 text-start text-sm shadow-xs ring-1 ring-gray-950/10 transition dark:bg-white/5 dark:ring-white/20"
        >
            <span x-text="display()" class="text-gray-950 dark:text-white"></span>
            <span class="flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                <span x-show="state && days[state]" class="hidden whitespace-nowrap sm:inline" x-text="state && days[state] ? hint(state) : ''"></span>
                <x-filament::icon icon="heroicon-o-calendar-days" class="h-5 w-5" />
            </span>
        </button>

        <div
            x-show="open"
            x-transition.opacity.duration.100ms
            x-cloak
            class="absolute z-30 mt-2 w-80 rounded-xl bg-white p-4 shadow-lg ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10"
        >
            <div class="mb-3 flex items-center justify-between">
                <button type="button" x-on:click="shift(-1)" class="rounded-lg p-1.5 text-gray-500 hover:bg-gray-100 dark:hover:bg-white/5" aria-label="{{ __('Previous month') }}">
                    <x-filament::icon icon="heroicon-m-chevron-left" class="h-5 w-5" />
                </button>
                <span class="text-sm font-semibold text-gray-950 dark:text-white" x-text="`${months[month]} ${year}`"></span>
                <button type="button" x-on:click="shift(1)" class="rounded-lg p-1.5 text-gray-500 hover:bg-gray-100 dark:hover:bg-white/5" aria-label="{{ __('Next month') }}">
                    <x-filament::icon icon="heroicon-m-chevron-right" class="h-5 w-5" />
                </button>
            </div>

            <div class="grid grid-cols-7 gap-1 text-center text-xs font-medium text-gray-400">
                @foreach ($weekdays as $weekday)
                    <span class="py-1">{{ $weekday }}</span>
                @endforeach
            </div>

            <div class="mt-1 grid grid-cols-7 gap-1">
                <template x-for="(day, index) in cells" :key="index">
                    <div class="aspect-square">
                        <button
                            type="button"
                            x-show="day"
                            x-on:click="pick(day)"
                            x-bind:title="day ? hint(day) : ''"
                            x-bind:class="{
                                'bg-[#1e1e2c] text-white': day === state,
                                'bg-[#f29f67]/20 text-[#9a4d1c] font-semibold hover:bg-[#f29f67]/35 dark:text-[#f8c49f]': day !== state && days[day],
                                'text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-white/5': day !== state && ! days[day],
                                'ring-1 ring-inset ring-gray-300 dark:ring-white/20': day === today && day !== state,
                            }"
                            class="relative flex h-full w-full items-center justify-center rounded-lg text-sm transition"
                        >
                            <span x-text="day ? Number(day.slice(8)) : ''"></span>
                            <span
                                x-show="days[day]"
                                x-text="days[day]?.orders"
                                x-bind:class="day === state ? 'bg-white text-[#1e1e2c]' : 'bg-[#f29f67] text-white'"
                                class="absolute -right-1 -top-1 min-w-4 rounded-full px-1 text-[0.625rem] leading-4 font-bold"
                            ></span>
                        </button>
                    </div>
                </template>
            </div>

            <div class="mt-3 flex items-center gap-2 border-t border-gray-100 pt-3 text-xs text-gray-500 dark:border-white/10 dark:text-gray-400">
                <span class="inline-block h-3 w-3 rounded bg-[#f29f67]/40"></span>
                {{ __('Days with orders to pick up') }}
            </div>
        </div>
    </div>
</x-dynamic-component>
