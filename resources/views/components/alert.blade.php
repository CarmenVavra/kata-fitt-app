@props(['tone' => 'jade'])
@php
    $classes = match ($tone) {
        'gold' => 'bg-gold-soft text-gold-ink',
        'brand' => 'bg-brand-soft text-brand-ink',
        default => 'bg-jade-soft text-jade-ink',
    };
@endphp
<div role="status" {{ $attributes->class("rounded-2xl px-4 py-3.5 text-[15px] font-semibold leading-[1.4] {$classes}") }}>
    {{ $slot }}
</div>
