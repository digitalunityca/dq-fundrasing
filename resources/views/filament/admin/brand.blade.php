@php
    $brandName = config('app.name');
    $firstWord = str($brandName)->before(' ')->toString();
    $monogram = mb_strlen($firstWord) <= 3
        ? $firstWord
        : str($brandName)->explode(' ')->take(2)->map(fn (string $word): string => mb_substr($word, 0, 1))->implode('');
@endphp

<span class="dq-brand">
    <span class="dq-brand-mark" aria-hidden="true">{{ $monogram }}</span>
    <span class="dq-brand-text">
        <span class="dq-brand-name">{{ $brandName }}</span>
        <span class="dq-brand-context">{{ __('Administration') }}</span>
    </span>
</span>
