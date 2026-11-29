<x-layouts.base title="Training">
    <main id="inhalt"
        x-data="workoutPlayer({ workoutId: {{ $workout->id }}, items: @js($items), sound: @js($user->sound_gong), countdown: @js($user->sound_countdown), volume: {{ $user->volume }}, alternativeUrl: @js(url('/training/'.$workout->id.'/uebungen')) })"
        class="mx-auto flex min-h-dvh max-w-[1200px] flex-col gap-3.5 px-4 pb-4 pt-3 tab:gap-[18px] tab:px-8 tab:pb-6 tab:pt-5 desk:px-10 desk:pb-7 desk:pt-6">

        <form x-ref="completeForm" method="POST" action="{{ route('workouts.complete', $workout) }}" class="hidden">
            @csrf
            <input type="hidden" name="duration_seconds" x-ref="duration" value="0">
        </form>

        {{-- Kopfzeile --}}
        <div class="flex items-center gap-3">
            <x-confirm-dialog :action="route('workouts.abort', $workout)" title="Training beenden?" confirm="Ja, beenden" cancel="Weiter trainieren"
                trigger-class="flex h-[52px] flex-none cursor-pointer items-center gap-2 whitespace-nowrap rounded-2xl border border-line bg-surface pl-3.5 pr-[18px] text-base font-bold text-ink"
                trigger-label="Training beenden">
                <x-slot:trigger>
                    <x-glyph name="x" :size="22" :stroke="2.2" />
                    <span class="tab:hidden">Ende</span><span class="hidden tab:inline">Training beenden</span>
                </x-slot:trigger>
                Dein Fortschritt dieser Einheit wird nicht gespeichert. Mit „Heute nur 10 Minuten“ bleibt deine Serie trotzdem am Leben.
            </x-confirm-dialog>
            <p class="m-0 min-w-0 flex-1 text-center text-sm font-bold leading-[1.25] tab:text-lg" aria-live="polite">
                <span x-text="`Übung ${index + 1} von ${items.length}`"></span><span class="text-muted"> · Phase: </span><span class="text-brand-ink" x-text="current.phase"></span>
            </p>
            <button type="button" @click="toggleSound()" :aria-pressed="soundOn" aria-label="Gong an/aus"
                class="flex size-[52px] flex-none cursor-pointer items-center justify-center rounded-2xl border border-line bg-surface"
                :class="soundOn ? 'text-ink' : 'text-muted'">
                <svg viewBox="0 0 24 24" width="24" height="24" class="fill-none stroke-current" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path x-show="soundOn" d="{{ \App\Support\Glyphs::path('vol') }}"></path>
                    <path x-show="!soundOn" x-cloak d="{{ \App\Support\Glyphs::path('mute') }}"></path>
                </svg>
            </button>
        </div>

        {{-- Gesamtfortschritt --}}
        <div class="flex gap-[5px]" role="progressbar" aria-label="Fortschritt der Einheit" aria-valuemin="1" :aria-valuemax="items.length" :aria-valuenow="index + 1">
            <template x-for="(item, i) in items" :key="i">
                <span class="h-2.5 flex-1 rounded-full"
                    :class="{ 'bg-jade': segmentState(i) === 'done', 'bg-brand': segmentState(i) === 'current', 'bg-raised': segmentState(i) === 'open' }"></span>
            </template>
        </div>

        {{-- Titel --}}
        <div class="flex flex-col gap-2.5 pt-1">
            <p x-show="resting" x-cloak class="eyebrow m-0 text-jade-ink">Pause · gleich geht's weiter</p>
            <h1 class="m-0 text-[30px] font-extrabold leading-[1.1] tracking-[-0.025em] tab:text-[44px]" x-text="current.name"></h1>
            <div class="flex flex-wrap gap-2">
                <span class="inline-flex h-8 items-center rounded-full px-3 text-sm font-bold"
                    :class="current.tone_class"
                    x-text="current.category"></span>
                <span class="inline-flex h-8 items-center gap-2 rounded-full bg-raised pl-2.5 pr-3.5 text-sm font-bold">
                    <svg viewBox="0 0 24 24" width="20" height="20" class="fill-none stroke-brand-ink" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path :d="current.gear_glyph"></path></svg>
                    <span x-text="current.gear_name"></span>
                </span>
                <template x-for="region in current.regions" :key="region">
                    <span class="inline-flex h-8 items-center rounded-full bg-jade-soft px-3 text-sm font-bold text-jade-ink" x-text="region"></span>
                </template>
            </div>
        </div>

        <div class="grid flex-1 grid-cols-[repeat(auto-fit,minmax(min(100%,400px),1fr))] items-center gap-6">
            {{-- Timer --}}
            <div class="flex flex-col items-center gap-5">
                <div class="relative aspect-square w-full max-w-[270px] tab:max-w-[340px] desk:max-w-[380px]">
                    <svg viewBox="0 0 200 200" class="absolute inset-0 size-full -rotate-90" aria-hidden="true">
                        <circle cx="100" cy="100" r="90" class="fill-none stroke-raised" stroke-width="12"></circle>
                        <circle cx="100" cy="100" r="90" class="timer-ring fill-none" stroke-width="12" stroke-linecap="round"
                            stroke-dasharray="565.49" :stroke-dashoffset="dashOffset" :class="resting ? 'stroke-jade' : 'stroke-brand'"></circle>
                    </svg>
                    <div class="absolute inset-0 flex flex-col items-center justify-center gap-0.5">
                        <span class="text-[76px] font-extrabold leading-none tracking-[-0.04em] tabular-nums tab:text-[108px]" x-text="clock" role="timer" aria-live="off"></span>
                        <span class="text-[15px] font-semibold text-muted">von <span x-text="totalClock"></span></span>
                    </div>
                </div>
                <div class="grid w-full max-w-[440px] grid-cols-2 gap-3">
                    <button type="button" @click="togglePlay()"
                        class="col-span-2 flex h-[72px] cursor-pointer items-center justify-center gap-3 rounded-[20px] border-0 bg-brand text-[21px] font-extrabold text-white hover:bg-brand-hi">
                        <svg viewBox="0 0 24 24" width="28" height="28" class="fill-current" aria-hidden="true">
                            <path x-show="running" d="{{ \App\Support\Glyphs::path('pause') }}"></path>
                            <path x-show="!running" x-cloak d="{{ \App\Support\Glyphs::path('play') }}"></path>
                        </svg>
                        <span x-text="running ? 'Pause' : 'Fortsetzen'">Pause</span>
                    </button>
                    <button type="button" @click="addTime()" class="btn-outline h-[60px] text-[17px]">
                        <x-glyph name="plus" :size="20" :stroke="2.4" />15 Sek.
                    </button>
                    <button type="button" @click="skip()" class="btn-outline h-[60px] text-[17px]">
                        <x-glyph name="skip" :size="20" solid />Überspringen
                    </button>
                    <button type="button" @click="alternative(true)" :disabled="swapping" :aria-busy="swapping"
                        :aria-label="resting ? 'Nächste Übung gegen eine leichtere tauschen' : 'Zu schwer – gegen eine leichtere Übung tauschen'"
                        class="btn-outline h-[56px] text-base disabled:cursor-wait disabled:opacity-60">
                        <x-glyph name="arrow" :size="20" class="rotate-90" />Zu schwer
                    </button>
                    <button type="button" @click="alternative()" :disabled="swapping" :aria-busy="swapping"
                        :aria-label="resting ? 'Nächste Übung tauschen' : 'Alternative für diesen Körperbereich'"
                        class="btn-outline h-[56px] text-base disabled:cursor-wait disabled:opacity-60">
                        <x-glyph name="sliders" :size="20" />Alternative
                    </button>
                    <p x-show="swapMessage" x-cloak x-text="swapMessage" role="status" class="col-span-2 m-0 text-center text-sm font-semibold text-muted"></p>
                </div>
            </div>

            {{-- Übungskarte --}}
            <section class="card overflow-hidden" aria-label="Hinweise zur Übung">
                <x-exercise-media item="current" size="lg" placeholder="h-[150px] tab:h-[230px]" />
                <div class="flex flex-col gap-3 px-5 pb-5 pt-[18px]">
                    <h2 class="eyebrow m-0">Auf diese 3 Dinge achten</h2>
                    <ol class="m-0 flex list-none flex-col gap-3 p-0">
                        <template x-for="(tip, i) in current.tips" :key="i">
                            <li class="flex items-center gap-3.5">
                                <span class="flex size-[34px] flex-none items-center justify-center rounded-full bg-brand-soft font-extrabold text-brand-ink" x-text="i + 1"></span>
                                <span class="text-[17px] font-semibold leading-[1.3] tab:text-xl" x-text="tip"></span>
                            </li>
                        </template>
                    </ol>
                </div>
            </section>
        </div>

        {{-- Als Nächstes --}}
        <div class="flex items-center gap-4 rounded-[20px] border border-line bg-surface px-5 py-3.5">
            <span class="eyebrow flex-none" x-text="resting ? 'Pause' : 'Danach'">Danach</span>
            <span class="min-w-0 flex-1 text-[15px] font-bold tab:text-lg" x-text="nextText"></span>
            <x-glyph name="arrow" :stroke="2.2" class="text-muted" />
        </div>

        <noscript><x-alert tone="gold">Der Workout-Player benötigt JavaScript.</x-alert></noscript>
    </main>
</x-layouts.base>
