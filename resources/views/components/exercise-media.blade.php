{{--
    Übungsvideo (selbst gehostet), Übungsbild (Standbild) oder gestreifter Platzhalter.
    `item` ist ein Alpine-Ausdruck für ein Objekt mit { slug, name, media }.
    Videos werden vollständig im eigenen Seitenverhältnis gezeigt (Hoch- oder Querformat, kein Zuschnitt) und lassen sich im Vollbild öffnen.
    `placeholder` = Höhen-Klassen für den Platzhalter (wie im Design).
--}}
@props(['item', 'size' => 'md', 'placeholder' => 'h-[170px]'])
@php
    $circle = $size === 'lg' ? 'size-16' : 'size-14';
@endphp
<div {{ $attributes->class('relative overflow-hidden') }}>
    <template x-for="m in [{{ $item }}]" :key="m.slug">
        <div class="w-full">
            <template x-if="m.media && m.media.image">
                <div class="w-full bg-white">
                    <img :src="m.media.image" :alt="'Übungsbild: ' + m.name" class="mx-auto block h-auto max-h-[60vh] w-full object-contain">
                </div>
            </template>
            <template x-if="m.media && !m.media.image">
                <div class="relative w-full bg-black" x-data="{
                    full() {
                        const v = this.$refs.video;
                        if (v.requestFullscreen) v.requestFullscreen();
                        else if (v.webkitEnterFullscreen) v.webkitEnterFullscreen();
                    },
                }">
                    <video x-ref="video" class="mx-auto block h-auto max-h-[60vh] min-h-40 w-full object-contain" autoplay loop muted playsinline preload="metadata"
                        :poster="m.media.poster" :aria-label="'Video: ' + m.name" @dblclick="full()">
                        <template x-for="s in m.media.sources" :key="s.src">
                            <source :src="s.src" :type="s.type">
                        </template>
                    </video>
                    <button type="button" @click="full()" aria-label="Video im Vollbild anzeigen"
                        class="absolute bottom-3 right-3 flex size-12 cursor-pointer items-center justify-center rounded-full border-0 bg-[rgba(5,6,10,.6)] text-white hover:bg-[rgba(5,6,10,.8)]">
                        <x-glyph name="expand" :size="22" />
                    </button>
                </div>
            </template>
            <template x-if="!m.media">
                <div class="stripes {{ $placeholder }} flex w-full flex-col items-center justify-center gap-2.5">
                    <span class="{{ $circle }} flex items-center justify-center rounded-full border border-line bg-surface text-ink" aria-hidden="true">
                        <x-glyph name="play" :size="$size === 'lg' ? 26 : 24" filled />
                    </span>
                    <span class="px-4 text-center font-mono text-xs tracking-[0.04em] text-muted">VIDEO / GIF · <span x-text="m.name"></span></span>
                </div>
            </template>
        </div>
    </template>
</div>
