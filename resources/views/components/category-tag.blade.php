@props(['category', 'size' => 'sm'])
@php
    /** @var \App\Enums\ExerciseCategory $category */
    $tone = match ($category->tone()) {
        'brand' => 'bg-brand-soft text-brand-ink',
        'jade' => 'bg-jade-soft text-jade-ink',
        default => 'bg-raised text-ink',
    };
    $dim = $size === 'md' ? 'h-8 text-sm' : 'h-7 text-[13px]';
@endphp
<span {{ $attributes->class("inline-flex items-center self-start rounded-full px-3 font-bold {$dim} {$tone}") }}>{{ $category->label() }}</span>
