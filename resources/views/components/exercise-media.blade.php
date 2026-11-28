{{--
    Übungsvideo (selbst gehostet) oder gestreifter Platzhalter.
    `item` ist ein Alpine-Ausdruck für ein Objekt mit { slug, name, media }.
    Bei jedem Wechsel der Übung (slug) wird das Video neu aufgebaut und startet von vorn.
--}}
@props(['item', 'size' => 'md'])
@php
    $circle = $size === 'lg' ? 'size-16' : 'size-14';
@endphp
<div {{ $attributes->class('relative overflow-hidden') }}>
    <template x-for="m in [{{ $item }}]" :key="m.slug">
        <div class="size-full">
            <template x-if="m.media">
                <video class="size-full bg-raised object-cover" autoplay loop muted playsinline preload="metadata"
                    :poster="m.media.poster" :aria-label="'Video: ' + m.name">
                    <template x-for="s in m.media.sources" :key="s.src">
                        <source :src="s.src" :type="s.type">
                    </template>
                </video>
            </template>
            <template x-if="!m.media">
                <div class="stripes flex size-full flex-col items-center justify-center gap-2.5">
                    <span class="{{ $circle }} flex items-center justify-center rounded-full border border-line bg-surface text-ink" aria-hidden="true">
                        <x-glyph name="play" :size="$size === 'lg' ? 26 : 24" filled />
                    </span>
                    <span class="px-4 text-center font-mono text-xs tracking-[0.04em] text-muted">VIDEO / GIF · <span x-text="m.name"></span></span>
                </div>
            </template>
        </div>
    </template>
</div>
