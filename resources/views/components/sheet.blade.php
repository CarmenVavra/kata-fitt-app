{{--
    Overlay-Panel im KataFit-Stil: mobil als Bottom-Sheet, ab Tablet als Drawer rechts.
    `show` = Alpine-Ausdruck für die Sichtbarkeit, `close` = Ausdruck zum Schließen.
--}}
@props(['show', 'close', 'labelledby', 'z' => 'z-50'])
<template x-teleport="body">
    <div x-show="{{ $show }}" x-cloak class="fixed inset-0 {{ $z }}" @keydown.escape.window="{{ $close }}">
        <div class="absolute inset-0 bg-scrim" @click="{{ $close }}" aria-hidden="true"></div>
        <div role="dialog" aria-modal="true" aria-labelledby="{{ $labelledby }}" x-trap.noscroll="{{ $show }}"
            {{ $attributes->class('no-scrollbar absolute inset-x-0 bottom-0 max-h-[90%] overflow-y-auto overflow-x-hidden rounded-t-[28px] border-t border-line bg-surface px-5 pb-7 pt-[22px] shadow-panel tab:inset-y-0 tab:left-auto tab:right-0 tab:max-h-none tab:w-[480px] tab:max-w-full tab:rounded-none tab:border-l tab:border-t-0 tab:p-7 tab:pb-8') }}>
            {{ $slot }}
        </div>
    </div>
</template>
