@props(['label', 'name', 'type' => 'text', 'value' => null, 'hint' => null, 'autocomplete' => null, 'required' => false, 'error' => null, 'bag' => 'default'])
@php
    $id = $attributes->get('id', 'field-'.($bag !== 'default' ? $bag.'-' : '').$name);
    $message = $error ?? $errors->getBag($bag)->first($name);
@endphp
<div {{ $attributes->only('class')->class('flex flex-col gap-2') }}>
    <label for="{{ $id }}" class="text-[15px] font-semibold">{{ $label }}</label>
    <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}"
        @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
        @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
        @if ($required) required @endif
        @if ($message) aria-invalid="true" aria-describedby="{{ $id }}-error" @elseif ($hint) aria-describedby="{{ $id }}-hint" @endif
        {{ $attributes->except(['class', 'id'])->merge(['class' => 'field-input']) }}>
    @if ($message)
        <p id="{{ $id }}-error" class="m-0 text-[13px] font-semibold text-brand-ink" role="alert">{{ $message }}</p>
    @elseif ($hint)
        <span id="{{ $id }}-hint" class="text-[13px] font-normal text-muted">{{ $hint }}</span>
    @endif
    {{ $slot }}
</div>
