<x-layouts.app title="Übungen & Dojo" :subtitle="count($exercises).' Übungen'" active="library" page-title="Dojo">
    <div x-data="exerciseLibrary({ exercises: @js($exercises) })" @keydown.escape.window="close()"
        class="mx-auto flex max-w-[1120px] flex-col gap-4">

        <div class="relative">
            <label for="exercise-search" class="sr-only">Übung suchen</label>
            <x-glyph name="search" :size="22" class="pointer-events-none absolute left-4 top-[17px] text-muted" />
            <input id="exercise-search" type="search" x-model="query" placeholder="Übung suchen, z. B. Mae-Geri" autocomplete="off"
                class="field-input h-14 rounded-2xl pl-[50px]">
        </div>

        <div class="flex flex-col gap-2.5">
            <div class="no-scrollbar flex gap-2 overflow-x-auto pb-0.5 tab:flex-wrap tab:overflow-visible tab:pb-0" role="group" aria-label="Nach Kategorie filtern">
                <button type="button" class="chip" @click="category = 'all'" :aria-pressed="category === 'all'">Alle</button>
                @foreach ($categories as $cat)
                    <button type="button" class="chip" @click="category = '{{ $cat->value }}'" :aria-pressed="category === '{{ $cat->value }}'">{{ $cat->label() }}</button>
                @endforeach
            </div>
            <div class="no-scrollbar flex gap-2 overflow-x-auto pb-0.5 tab:flex-wrap tab:overflow-visible tab:pb-0" role="group" aria-label="Nach Gerät filtern">
                <button type="button" class="chip" @click="gear = 'all'" :aria-pressed="gear === 'all'">Alle Geräte</button>
                @foreach ($equipment as $item)
                    <button type="button" class="chip" @click="gear = '{{ $item->slug }}'" :aria-pressed="gear === '{{ $item->slug }}'">
                        <x-glyph :d="$item->glyph" :size="20" />{{ $item->short_name }}
                    </button>
                @endforeach
            </div>
        </div>

        <p class="m-0 text-sm font-semibold text-muted" aria-live="polite"><span x-text="filtered.length"></span> Übungen</p>

        <ul class="m-0 grid list-none grid-cols-[repeat(auto-fill,minmax(min(100%,250px),1fr))] gap-3.5 p-0">
            <template x-for="e in filtered" :key="e.slug">
                <li>
                    <button type="button" @click="open(e.slug)" aria-haspopup="dialog"
                        class="flex h-full w-full cursor-pointer flex-col overflow-hidden rounded-[22px] border border-line bg-surface p-0 text-left text-ink hover:border-brand">
                        <span class="stripes relative flex h-24 w-full items-end overflow-hidden px-3 py-2.5">
                            {{-- Vorschaubild statt 58 laufender Videos im Raster --}}
                            <template x-if="e.media && e.media.poster">
                                <img :src="e.media.poster" alt="" loading="lazy" class="absolute inset-0 size-full object-cover">
                            </template>
                            <span class="relative inline-flex h-7 items-center rounded-full px-3 text-[13px] font-bold"
                                :class="{ 'bg-brand-soft text-brand-ink': e.tone === 'brand', 'bg-jade-soft text-jade-ink': e.tone === 'jade', 'bg-surface text-ink': e.tone === 'neutral' }"
                                x-text="e.category_label"></span>
                            <span x-show="e.media" class="absolute bottom-2.5 right-3 inline-flex h-7 items-center gap-1 rounded-full bg-surface px-2.5 text-xs font-bold text-ink">
                                <x-glyph name="play" :size="14" filled />Video
                            </span>
                            <span x-show="!e.media" class="absolute bottom-2.5 right-3 font-mono text-xs text-muted" aria-hidden="true">VIDEO</span>
                        </span>
                        <span class="flex flex-col gap-2.5 px-4 pb-4 pt-3.5">
                            <span class="text-[17px] font-extrabold leading-[1.25] tracking-[-0.01em]" x-text="e.name"></span>
                            <span class="flex items-center gap-2 text-sm font-semibold text-muted">
                                <svg viewBox="0 0 24 24" width="18" height="18" class="flex-none fill-none stroke-current" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path :d="e.gear_glyph"></path></svg>
                                <span x-text="e.gear_name"></span>
                            </span>
                            <span class="flex items-center justify-between text-[13px] font-bold">
                                <span class="flex items-center gap-1.5 text-muted">
                                    <span class="size-3 flex-none rounded-full border border-[rgba(128,128,128,.5)]" :style="{ background: e.belt_color }" aria-hidden="true"></span>
                                    <span x-text="e.belt"></span>
                                </span>
                                <span x-text="e.duration + ' Sek.'"></span>
                            </span>
                        </span>
                    </button>
                </li>
            </template>
        </ul>
        <p x-show="filtered.length === 0" x-cloak class="m-0 rounded-[22px] bg-raised p-6 text-center text-muted">Keine Übung passt zu dieser Auswahl.</p>

        {{-- Detail: Mobil Bottom-Sheet, sonst Drawer --}}
        <template x-teleport="body">
            <div x-show="detail" x-cloak class="fixed inset-0 z-50">
                <div class="absolute inset-0 bg-scrim" @click="close()" aria-hidden="true"></div>
                <div role="dialog" aria-modal="true" aria-labelledby="detail-title" x-trap.noscroll="detail !== null"
                    class="no-scrollbar absolute inset-x-0 bottom-0 max-h-[90%] overflow-y-auto overflow-x-hidden rounded-t-[28px] border-t border-line bg-surface px-5 pb-7 pt-[22px] shadow-panel tab:inset-y-0 tab:left-auto tab:right-0 tab:max-h-none tab:w-[480px] tab:max-w-full tab:rounded-none tab:border-l tab:border-t-0 tab:p-7 tab:pb-8">
                    <template x-if="detail">
                        <div class="flex flex-col gap-[18px]">
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex flex-col gap-2.5">
                                    <span class="inline-flex h-7 items-center self-start rounded-full px-3 text-[13px] font-bold"
                                        :class="{ 'bg-brand-soft text-brand-ink': detail.tone === 'brand', 'bg-jade-soft text-jade-ink': detail.tone === 'jade', 'bg-raised text-ink': detail.tone === 'neutral' }"
                                        x-text="detail.category_label"></span>
                                    <h2 id="detail-title" class="m-0 text-[26px] font-extrabold leading-[1.15] tracking-[-0.02em]" x-text="detail.name"></h2>
                                </div>
                                <button type="button" @click="close()" aria-label="Schließen" class="flex size-12 flex-none cursor-pointer items-center justify-center rounded-full border-0 bg-raised text-ink">
                                    <x-glyph name="x" :size="22" :stroke="2.2" />
                                </button>
                            </div>
                            <x-exercise-media item="detail" class="h-[170px] rounded-[20px]" />
                            <div class="flex flex-wrap gap-2">
                                <span class="inline-flex h-[34px] items-center gap-2 rounded-full bg-raised pl-2.5 pr-3.5 text-sm font-bold">
                                    <svg viewBox="0 0 24 24" width="20" height="20" class="fill-none stroke-brand-ink" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path :d="detail.gear_glyph"></path></svg>
                                    <span x-text="detail.gear_name"></span>
                                </span>
                                <span class="inline-flex h-[34px] items-center gap-2 rounded-full bg-gold-soft px-3.5 text-sm font-bold text-gold-ink">
                                    <span class="size-3 rounded-full border border-[rgba(128,128,128,.5)]" :style="{ background: detail.belt_color }" aria-hidden="true"></span>
                                    <span x-text="detail.belt"></span>
                                </span>
                                <span class="inline-flex h-[34px] items-center rounded-full bg-raised px-3.5 text-sm font-bold" x-text="detail.duration + ' Sek.'"></span>
                            </div>
                            <div class="flex flex-col gap-1">
                                <h3 class="eyebrow m-0">Ziel &amp; Fokus</h3>
                                <p class="m-0 text-[17px] font-semibold" x-text="detail.focus"></p>
                            </div>
                            <div class="flex flex-col gap-3">
                                <h3 class="eyebrow m-0">Schritt für Schritt</h3>
                                <ol class="m-0 flex list-none flex-col gap-3 p-0">
                                    <template x-for="(step, i) in detail.steps" :key="i">
                                        <li class="flex items-start gap-3.5">
                                            <span class="flex size-8 flex-none items-center justify-center rounded-full bg-brand-soft text-[15px] font-extrabold text-brand-ink" x-text="i + 1"></span>
                                            <span class="pt-[3px] text-base leading-[1.45]" x-text="step"></span>
                                        </li>
                                    </template>
                                </ol>
                            </div>
                            <div class="flex flex-col gap-3">
                                <h3 class="eyebrow m-0">Haltungshinweise</h3>
                                <ul class="m-0 flex list-none flex-col gap-2 p-0">
                                    <template x-for="(tip, i) in detail.tips" :key="i">
                                        <li class="flex items-center gap-2.5 text-base font-semibold">
                                            <x-glyph name="check" :size="18" :stroke="2.6" class="text-jade-ink" />
                                            <span x-text="tip"></span>
                                        </li>
                                    </template>
                                </ul>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </template>
    </div>
</x-layouts.app>
