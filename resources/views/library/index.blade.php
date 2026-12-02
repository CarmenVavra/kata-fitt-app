@php
    $formErrors = $errors->getBag('exercise');
    $genErrors = $errors->getBag('generate');
    $formOld = $formErrors->any() ? [
        'id' => old('exercise_id') ? (int) old('exercise_id') : null,
        'name' => old('name', ''), 'category' => old('category', 'strength'), 'equipment_slug' => old('equipment_slug'),
        'region' => old('region'), 'regions' => (array) old('regions', []), 'joints' => (array) old('joints', []), 'difficulty_level' => (int) old('difficulty_level', 2),
        'load_level' => old('load_level', 'moderate'), 'duration_seconds' => (int) old('duration_seconds', 40), 'reps' => old('reps', ''),
        'focus' => old('focus', ''), 'steps_text' => old('steps_text', ''), 'tips' => array_pad((array) old('tips', []), 3, ''),
    ] : null;
    $defaults = ['gear' => \App\Models\Equipment::BODYWEIGHT, 'region' => $regions->first()?->slug];
@endphp
<x-layouts.app title="Übungen & Dojo" :subtitle="count($exercises).' Übungen'" active="library" page-title="Dojo">
    <div x-data="exerciseLibrary({ exercises: @js($exercises), exerciseUrl: @js(url('/dojo/uebungen')), defaults: @js($defaults), formOld: @js($formOld), generatorOpen: @js($genErrors->any()) })"
        class="mx-auto flex max-w-[1120px] flex-col gap-4">

        <div class="flex flex-col gap-3 tab:flex-row">
            <div class="relative flex-1">
                <label for="exercise-search" class="sr-only">Übung suchen</label>
                <x-glyph name="search" :size="22" class="pointer-events-none absolute left-4 top-[17px] text-muted" />
                <input id="exercise-search" type="search" x-model="query" placeholder="Übung suchen, z. B. Mae-Geri" autocomplete="off"
                    class="field-input h-14 rounded-2xl pl-[50px]">
            </div>
            <div class="grid grid-cols-2 gap-3 tab:flex">
                <button type="button" @click="newExercise()" aria-haspopup="dialog" class="btn-outline h-14 px-4 text-[15px]">
                    <x-glyph name="plus" :size="20" :stroke="2.4" />Eigene Übung
                </button>
                <button type="button" @click="generator = true" aria-haspopup="dialog" class="btn-outline h-14 px-4 text-[15px]">
                    <x-glyph name="sliders" :size="20" />Generieren
                </button>
            </div>
        </div>

        <div class="flex flex-col gap-2.5">
            <div class="no-scrollbar flex gap-2 overflow-x-auto pb-0.5 tab:flex-wrap tab:overflow-visible tab:pb-0" role="group" aria-label="Nach Kategorie filtern">
                <button type="button" class="chip" @click="category = 'all'" :aria-pressed="category === 'all'">Alle</button>
                @foreach ($categories as $cat)
                    <button type="button" class="chip" @click="category = '{{ $cat->value }}'" :aria-pressed="category === '{{ $cat->value }}'">{{ $cat->label() }}</button>
                @endforeach
            </div>
            <div class="no-scrollbar flex gap-2 overflow-x-auto pb-0.5 tab:flex-wrap tab:overflow-visible tab:pb-0" role="group" aria-label="Nach Körperbereich filtern">
                <button type="button" class="chip" @click="region = 'all'" :aria-pressed="region === 'all'">Alle Bereiche</button>
                @foreach ($regions as $r)
                    <button type="button" class="chip" @click="region = '{{ $r->slug }}'" :aria-pressed="region === '{{ $r->slug }}'">{{ $r->short_name }}</button>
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
                            {{-- Vorschaubild statt laufender Videos im Raster --}}
                            <template x-if="e.media && e.media.poster">
                                <img :src="e.media.poster" alt="" loading="lazy" class="absolute"
                                    :class="e.media.image ? 'bottom-0 right-0 top-0 h-full w-auto max-w-[55%] rounded-l-[14px] bg-white object-contain' : 'inset-0 size-full object-cover'">
                            </template>
                            <span class="relative inline-flex h-7 items-center rounded-full px-3 text-[13px] font-bold"
                                :class="e.tone_class"
                                x-text="e.category_label"></span>
                            <span x-show="e.is_own" class="absolute left-3 top-2.5 inline-flex h-6 items-center rounded-full bg-gold-soft px-2.5 text-xs font-bold text-gold-ink">Eigene</span>
                            <span x-show="e.media && !e.media.image" class="absolute bottom-2.5 right-3 inline-flex h-7 items-center gap-1 rounded-full bg-surface px-2.5 text-xs font-bold text-ink">
                                <x-glyph name="play" :size="14" filled />Video
                            </span>
                            <span x-show="!e.media" class="absolute bottom-2.5 right-3 font-mono text-xs text-muted" aria-hidden="true">VIDEO</span>
                        </span>
                        <span class="flex flex-1 flex-col gap-2.5 px-4 pb-4 pt-3.5">
                            <span class="text-[17px] font-extrabold leading-[1.25] tracking-[-0.01em]" x-text="e.name"></span>
                            <span class="flex items-center gap-2 text-sm font-semibold text-muted">
                                <svg viewBox="0 0 24 24" width="18" height="18" class="flex-none fill-none stroke-current" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path :d="e.gear_glyph"></path></svg>
                                <span x-text="e.gear_name"></span>
                            </span>
                            <span class="text-[13px] font-semibold text-jade-ink" x-text="e.region_names.join(' · ')"></span>
                            <span class="mt-auto flex items-center justify-between text-[13px] font-bold">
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
        <x-sheet show="detail" close="close()" labelledby="detail-title">
            <template x-if="detail">
                <div class="flex flex-col gap-[18px]">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex flex-col gap-2.5">
                            <span class="inline-flex h-7 items-center self-start rounded-full px-3 text-[13px] font-bold"
                                :class="detail.tone_class"
                                x-text="detail.category_label"></span>
                            <h2 id="detail-title" class="m-0 text-[26px] font-extrabold leading-[1.15] tracking-[-0.02em]" x-text="detail.name"></h2>
                        </div>
                        <button type="button" @click="close()" aria-label="Schließen" class="flex size-12 flex-none cursor-pointer items-center justify-center rounded-full border-0 bg-raised text-ink">
                            <x-glyph name="x" :size="22" :stroke="2.2" />
                        </button>
                    </div>
                    <x-exercise-media item="detail" class="rounded-[20px]" />
                    <div class="flex flex-wrap gap-2">
                        <span class="inline-flex h-[34px] items-center gap-2 rounded-full bg-raised pl-2.5 pr-3.5 text-sm font-bold">
                            <svg viewBox="0 0 24 24" width="20" height="20" class="fill-none stroke-brand-ink" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path :d="detail.gear_glyph"></path></svg>
                            <span x-text="detail.gear_name"></span>
                        </span>
                        <span class="inline-flex h-[34px] items-center gap-2 rounded-full bg-gold-soft px-3.5 text-sm font-bold text-gold-ink">
                            <span class="size-3 rounded-full border border-[rgba(128,128,128,.5)]" :style="{ background: detail.belt_color }" aria-hidden="true"></span>
                            <span x-text="detail.belt"></span>
                        </span>
                        <span class="inline-flex h-[34px] items-center rounded-full bg-raised px-3.5 text-sm font-bold" x-text="detail.reps ?? (detail.duration + ' Sek.')"></span>
                        <span class="inline-flex h-[34px] items-center rounded-full bg-raised px-3.5 text-sm font-bold" x-text="detail.load + ' · Stufe ' + detail.difficulty + '/5'"></span>
                    </div>
                    <div class="flex flex-col gap-2">
                        <h3 class="eyebrow m-0">Körperbereiche</h3>
                        <ul class="m-0 flex list-none flex-wrap gap-2 p-0">
                            <template x-for="(name, i) in detail.region_names" :key="name">
                                <li class="inline-flex h-8 items-center rounded-full px-3 text-sm font-bold" :class="i === 0 ? 'bg-jade-soft text-jade-ink' : 'bg-raised text-ink'" x-text="name"></li>
                            </template>
                        </ul>
                    </div>
                    <div class="flex flex-col gap-2" x-show="detail.joint_names.length">
                        <h3 class="eyebrow m-0">Belastet besonders</h3>
                        <ul class="m-0 flex list-none flex-wrap gap-2 p-0">
                            <template x-for="name in detail.joint_names" :key="name">
                                <li class="inline-flex h-8 items-center rounded-full bg-gold-soft px-3 text-sm font-bold text-gold-ink" x-text="name"></li>
                            </template>
                        </ul>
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
                    <template x-if="detail.is_own">
                        <div class="flex flex-col gap-2 border-t border-line pt-4">
                            <button type="button" x-show="!confirmRemove" @click="editExercise(detail)" class="btn-outline h-[52px] text-base">
                                <x-glyph name="sliders" :size="20" />Übung bearbeiten
                            </button>
                            <button type="button" x-show="!confirmRemove" @click="confirmRemove = true" class="btn-ghost text-brand-ink">
                                <span class="inline-flex items-center gap-2"><x-glyph name="trash" :size="20" />Übung entfernen</span>
                            </button>
                            {{-- Bestätigung (eigener Dialog statt window.confirm) --}}
                            <form x-show="confirmRemove" method="POST" :action="`${exerciseUrl}/${detail.id}`" class="flex flex-col gap-3 rounded-[20px] bg-raised p-4" role="alertdialog" aria-label="Übung entfernen?">
                                @csrf
                                @method('DELETE')
                                <p class="m-0 text-base font-semibold">Übung wirklich entfernen? Vergangene Einheiten bleiben unverändert.</p>
                                <button type="submit" class="btn-primary h-[52px] text-base">Ja, entfernen</button>
                                <button type="button" class="btn-ghost" @click="confirmRemove = false">Abbrechen</button>
                            </form>
                        </div>
                    </template>
                </div>
            </template>
        </x-sheet>

        {{-- Eigene Übung anlegen / bearbeiten --}}
        <x-sheet show="form !== null" close="form = null" labelledby="form-title" z="z-[55]">
            <template x-if="form">
                <form method="POST" :action="formAction()" class="flex flex-col gap-4" novalidate>
                    @csrf
                    <input type="hidden" name="_method" :value="form.id ? 'PUT' : 'POST'">
                    <input type="hidden" name="exercise_id" :value="form.id ?? ''">
                    <div class="flex items-center justify-between gap-3">
                        <h2 id="form-title" class="m-0 text-2xl font-extrabold tracking-[-0.02em]" x-text="form.id ? 'Übung bearbeiten' : 'Eigene Übung'"></h2>
                        <button type="button" @click="form = null" aria-label="Schließen" class="flex size-12 flex-none cursor-pointer items-center justify-center rounded-full border-0 bg-raised text-ink">
                            <x-glyph name="x" :size="22" :stroke="2.2" />
                        </button>
                    </div>
                    @if ($formErrors->any())
                        <x-alert tone="brand">{{ $formErrors->first() }}</x-alert>
                    @endif

                    <div class="flex flex-col gap-2">
                        <label for="ex-name" class="field-label">Titel</label>
                        <input id="ex-name" name="name" type="text" x-model="form.name" required maxlength="80" class="field-input" @if ($formErrors->has('name')) aria-invalid="true" @endif>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="flex flex-col gap-2">
                            <label for="ex-category" class="field-label">Kategorie</label>
                            <select id="ex-category" name="category" x-model="form.category" class="field-input">
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->value }}">{{ $cat->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="flex flex-col gap-2">
                            <label for="ex-gear" class="field-label">Gerät</label>
                            <select id="ex-gear" name="equipment_slug" x-model="form.equipment_slug" class="field-input">
                                @foreach ($equipment as $item)
                                    <option value="{{ $item->slug }}">{{ $item->short_name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="flex flex-col gap-2">
                        <label for="ex-region" class="field-label">Primärer Körperbereich</label>
                        <select id="ex-region" name="region" x-model="form.region" class="field-input">
                            @foreach ($regions as $r)
                                <option value="{{ $r->slug }}">{{ $r->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <fieldset class="m-0 flex flex-col gap-2 border-0 p-0">
                        <legend class="field-label mb-2">Weitere Bereiche (optional)</legend>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($regions as $r)
                                <label x-show="form.region !== '{{ $r->slug }}'" class="chip has-[:focus-visible]:outline-3 has-[:focus-visible]:outline-brand-hi" :class="form.regions.includes('{{ $r->slug }}') && 'is-active'">
                                    <input type="checkbox" name="regions[]" value="{{ $r->slug }}" x-model="form.regions" class="sr-only">{{ $r->short_name }}
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                    <fieldset class="m-0 flex flex-col gap-2 border-0 p-0">
                        <legend class="field-label mb-2">Belastet besonders (optional)</legend>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($joints as $j)
                                <label class="chip relative has-[:focus-visible]:outline-3 has-[:focus-visible]:outline-brand-hi" :class="form.joints.includes('{{ $j->value }}') && 'is-active'">
                                    <input type="checkbox" name="joints[]" value="{{ $j->value }}" x-model="form.joints" class="sr-only">{{ $j->label() }}
                                </label>
                            @endforeach
                        </div>
                        <span class="text-[13px] text-muted">Wer diese Bereiche schont, bekommt die Übung nicht vorgeschlagen.</span>
                    </fieldset>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="flex flex-col gap-2">
                            <label for="ex-load" class="field-label">Belastung</label>
                            <select id="ex-load" name="load_level" x-model="form.load_level" class="field-input">
                                @foreach ($loads as $load)
                                    <option value="{{ $load->value }}">{{ $load->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="flex flex-col gap-2">
                            <label for="ex-difficulty" class="field-label">Schwierigkeit (1–5)</label>
                            <input id="ex-difficulty" name="difficulty_level" type="number" min="1" max="5" x-model.number="form.difficulty_level" class="field-input">
                        </div>
                        <div class="flex flex-col gap-2">
                            <label for="ex-duration" class="field-label">Dauer (Sek.)</label>
                            <input id="ex-duration" name="duration_seconds" type="number" min="10" max="600" step="5" x-model.number="form.duration_seconds" class="field-input">
                        </div>
                        <div class="flex flex-col gap-2">
                            <label for="ex-reps" class="field-label">Wiederholungen</label>
                            <input id="ex-reps" name="reps" type="text" maxlength="40" x-model="form.reps" placeholder="z. B. 10 Wdh." class="field-input">
                        </div>
                    </div>
                    <div class="flex flex-col gap-2">
                        <label for="ex-focus" class="field-label">Ziel &amp; Fokus</label>
                        <input id="ex-focus" name="focus" type="text" maxlength="160" x-model="form.focus" placeholder="z. B. Schultern, Haltung" class="field-input">
                    </div>
                    <div class="flex flex-col gap-2">
                        <label for="ex-steps" class="field-label">Schritt für Schritt</label>
                        <textarea id="ex-steps" name="steps_text" rows="5" x-model="form.steps_text" class="field-input" aria-describedby="ex-steps-hint"></textarea>
                        <span id="ex-steps-hint" class="text-[13px] text-muted">Eine Zeile pro Schritt, mindestens 2.</span>
                    </div>
                    <fieldset class="m-0 flex flex-col gap-2 border-0 p-0">
                        <legend class="field-label mb-2">3 Haltungshinweise</legend>
                        <template x-for="(tip, i) in form.tips" :key="i">
                            <input type="text" name="tips[]" maxlength="60" x-model="form.tips[i]" :aria-label="'Haltungshinweis ' + (i + 1)" class="field-input">
                        </template>
                    </fieldset>
                    <p class="m-0 text-[13px] text-muted">Doppelte Übungen werden erkannt und nicht gespeichert.</p>
                    <button type="submit" class="btn-primary" x-text="form.id ? 'Speichern' : 'Übung anlegen'"></button>
                </form>
            </template>
        </x-sheet>

        {{-- Übungs-Generator für Körperbereiche --}}
        <x-sheet show="generator" close="generator = false" labelledby="gen-title" z="z-[55]">
            <form method="POST" action="{{ route('exercises.generate') }}" class="flex flex-col gap-5" x-data="{ picked: @js((array) old('regions', [])) }">
                @csrf
                <div class="flex items-center justify-between gap-3">
                    <h2 id="gen-title" class="m-0 text-2xl font-extrabold tracking-[-0.02em]">Übungen generieren</h2>
                    <button type="button" @click="generator = false" aria-label="Schließen" class="flex size-12 flex-none cursor-pointer items-center justify-center rounded-full border-0 bg-raised text-ink">
                        <x-glyph name="x" :size="22" :stroke="2.2" />
                    </button>
                </div>
                <p class="m-0 text-base leading-[1.5] text-muted">Neue Varianten aus bewährten Bewegungsmustern – mit Tempo-, Stand- und Griff-Variationen. Was es schon gibt, wird übersprungen.</p>
                @if ($genErrors->any())
                    <x-alert tone="brand">{{ $genErrors->first() }}</x-alert>
                @endif
                <fieldset class="m-0 flex flex-col gap-2.5 border-0 p-0">
                    <legend class="eyebrow mb-2.5">Körperbereiche</legend>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($regions as $r)
                            <label class="chip h-12 has-[:focus-visible]:outline-3 has-[:focus-visible]:outline-brand-hi" :class="picked.includes('{{ $r->slug }}') && 'is-active'">
                                <input type="checkbox" name="regions[]" value="{{ $r->slug }}" x-model="picked" class="sr-only">{{ $r->short_name }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                <div class="flex flex-col gap-2">
                    <label for="gen-count" class="field-label">Anzahl</label>
                    <select id="gen-count" name="count" class="field-input">
                        @foreach ([3, 5, 8, 12] as $n)
                            <option value="{{ $n }}" @selected((int) old('count', 5) === $n)>{{ $n }} Übungen</option>
                        @endforeach
                    </select>
                </div>
                <div x-data="{ only: true }">
                    <input type="hidden" name="only_active" :value="only ? 1 : 0">
                    <button type="button" role="switch" :aria-checked="only ? 'true' : 'false'" @click="only = !only"
                        class="flex min-h-14 w-full cursor-pointer items-center gap-3.5 rounded-[18px] border border-line bg-surface px-4 text-left text-ink">
                        <span class="flex flex-1 flex-col gap-px">
                            <span class="text-base font-semibold">Nur mit meinem aktiven Equipment</span>
                            <span class="text-[13px] text-muted">Sonst auch für Geräte, die du (noch) nicht nutzt</span>
                        </span>
                        <x-switch on="only" />
                    </button>
                </div>
                <button type="submit" class="btn-primary" :disabled="picked.length === 0">Jetzt generieren</button>
            </form>
        </x-sheet>
    </div>
</x-layouts.app>
