@props(['size' => 'md', 'wordmark' => true])
@php
    $box = match ($size) {
        'lg' => 'size-[52px] rounded-2xl text-[26px]',
        'sm' => 'size-11 rounded-[14px] text-[22px]',
        default => 'size-12 rounded-[15px] text-2xl',
    };
    $word = match ($size) {
        'lg' => 'text-[28px]',
        'sm' => 'text-[22px]',
        default => 'text-[26px]',
    };
@endphp
<div {{ $attributes->class('flex items-center gap-3') }}>
    <div class="{{ $box }} flex items-center justify-center bg-brand font-extrabold text-white" aria-hidden="true">K</div>
    @if ($wordmark)
        <div class="{{ $word }} font-extrabold tracking-[-0.02em]">Kata<span class="text-brand-ink">Fit</span></div>
    @else
        <span class="sr-only">KataFit</span>
    @endif
</div>
