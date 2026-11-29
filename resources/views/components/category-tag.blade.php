@props(['category', 'size' => 'sm'])
@php
    /** @var \App\Enums\ExerciseCategory $category */
    $tone = $category->toneClasses();
    $dim = $size === 'md' ? 'h-8 text-sm' : 'h-7 text-[13px]';
@endphp
<span {{ $attributes->class("inline-flex items-center self-start rounded-full px-3 font-bold {$dim} {$tone}") }}>{{ $category->label() }}</span>
