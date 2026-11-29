<x-layouts.app title="Bereit für deine Einheit?" :subtitle="$greeting" active="home" page-title="Heute">
    <div x-data="{ sheet: false, focus: @js($plan->dayType), gear: @js($planSlugs), defaults: @js($planDefaults), regions: @js($options->regions) }"
        @keydown.escape.window="sheet = false"
        class="mx-auto grid max-w-[1120px] grid-cols-[repeat(auto-fit,minmax(min(100%,340px),1fr))] items-start gap-5">

        <div class="flex flex-col gap-5">
            @if ($errors->any())
                <x-alert tone="brand">{{ $errors->first() }}</x-alert>
            @endif
            @if ($trainedToday && ! session('status'))
                <x-alert>Heute schon trainiert – stark! Morgen ist Pause oder eine sanfte Einheit völlig okay.</x-alert>
            @endif
            @if ($plan->gentleReason === 'mode')
                <x-alert tone="gold">Sanfter Modus: nur leichte Übungen, keine Sprünge, längere Pausen und Aufwärmen.</x-alert>
            @elseif ($plan->gentleReason === 'checkin')
                <x-alert tone="gold">Sanfter geplant nach deinem letzten Check-in: weniger Intensität, keine Sprünge, längere Pausen.</x-alert>
            @endif

            @if ($suggestion)
                <section class="card flex flex-col gap-3 border-gold/60 p-5" aria-labelledby="suggestion-title">
                    <h2 id="suggestion-title" class="m-0 text-lg font-extrabold">{{ $suggestion['title'] }}</h2>
                    <p class="m-0 text-[15px] leading-[1.45] text-muted">{{ $suggestion['text'] }}</p>
                    <div class="grid grid-cols-[repeat(auto-fit,minmax(160px,1fr))] gap-2">
                        <form method="POST" action="{{ route('today.suggestion') }}">
                            @csrf
                            <input type="hidden" name="type" value="{{ $suggestion['type'] }}">
                            <input type="hidden" name="action" value="accept">
                            <button type="submit" class="btn-outline h-[52px] w-full border-gold text-base">{{ $suggestion['accept'] }}</button>
                        </form>
                        <form method="POST" action="{{ route('today.suggestion') }}">
                            @csrf
                            <input type="hidden" name="type" value="{{ $suggestion['type'] }}">
                            <input type="hidden" name="action" value="dismiss">
                            <button type="submit" class="btn-ghost h-[52px]">{{ $suggestion['dismiss'] }}</button>
                        </form>
                    </div>
                </section>
            @endif

            {{-- Hero-Karte --}}
            <section class="card relative flex flex-col overflow-hidden p-6" aria-labelledby="hero-title">
                <div class="absolute -right-[90px] -top-[90px] size-[260px] rounded-full border-[26px] border-brand-soft" aria-hidden="true"></div>
                <div class="absolute -right-10 -top-10 size-40 rounded-full border-2 border-brand-soft" aria-hidden="true"></div>
                <div class="relative flex flex-wrap items-center gap-2.5">
                    <span class="inline-flex h-7 items-center rounded-full bg-brand px-3 text-[13px] font-extrabold tracking-[0.02em] text-white">Tag {{ $plan->dayType }}</span>
                    <span class="text-xs font-bold uppercase tracking-[0.08em] text-brand-ink">
                        {{ $plan->isRotationDay ? 'Kein Nachdenken nötig' : 'Heute selbst gewählt' }}
                    </span>
                </div>
                <h2 id="hero-title" class="relative mb-1.5 mt-4 text-[34px] font-extrabold leading-[1.08] tracking-[-0.025em]">{{ $plan->title }}</h2>
                <p class="relative m-0 text-base leading-[1.45] text-muted">{{ $plan->subtitle }}</p>
                <div class="relative mb-3.5 mt-[22px] flex items-center gap-2.5">
                    <x-glyph name="clock" :size="28" class="text-jade-ink" />
                    <span class="text-[34px] font-extrabold leading-none tracking-[-0.02em]">{{ $plan->minutes }}<span class="text-xl font-bold text-muted"> Min.</span></span>
                </div>
                <ul class="relative m-0 mb-6 flex list-none flex-wrap gap-2 p-0" aria-label="Geräte für heute">
                    @foreach ($plan->equipment as $item)
                        <li class="inline-flex h-9 items-center gap-2 rounded-full bg-raised pl-2.5 pr-3.5 text-sm font-semibold">
                            <x-glyph :d="$item->glyph" :size="20" class="text-brand-ink" />{{ $item->short_name }}
                        </li>
                    @endforeach
                </ul>
                @if ($plan->regions !== [])
                    <p class="relative -mt-3 mb-5 flex flex-wrap items-center gap-2 text-sm font-semibold text-muted">
                        <span>Körperfokus:</span>
                        @foreach ($regions->whereIn('slug', $plan->regions) as $region)
                            <span class="inline-flex h-8 items-center rounded-full bg-jade-soft px-3 font-bold text-jade-ink">{{ $region->short_name }}</span>
                        @endforeach
                    </p>
                @endif
                <form method="POST" action="{{ route('workouts.store') }}" class="relative">
                    @csrf
                    <button type="submit" class="flex h-[68px] w-full cursor-pointer items-center justify-center gap-3 rounded-[20px] border-0 bg-brand text-xl font-extrabold text-white shadow-cta hover:bg-brand-hi">
                        <x-glyph name="play" :size="26" filled />
                        Heutiges Training starten
                    </button>
                </form>
            </section>

            {{-- Schnellaktionen --}}
            <div class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,210px),1fr))] gap-3">
                <form method="POST" action="{{ route('today.options') }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="short" value="{{ $options->short ? 0 : 1 }}">
                    <button type="submit" aria-pressed="{{ $options->short ? 'true' : 'false' }}"
                        class="flex min-h-20 w-full cursor-pointer items-center gap-3.5 rounded-[20px] p-4 text-left text-ink {{ $options->short ? 'border border-jade bg-jade-soft' : 'border border-line bg-surface hover:bg-raised' }}">
                        <span class="flex size-12 flex-none items-center justify-center rounded-[15px] bg-jade-soft text-jade-ink"><x-glyph name="flame" /></span>
                        <span class="flex flex-col gap-0.5">
                            <span class="text-base font-bold">{{ $options->short ? '10-Minuten-Modus aktiv' : 'Heute nur 10 Minuten' }}</span>
                            <span class="text-[13px] text-muted">{{ $options->short ? 'Tippen zum Zurücksetzen' : 'Hält deine Serie am Leben' }}</span>
                        </span>
                    </button>
                </form>
                <button type="button" @click="sheet = true" aria-haspopup="dialog"
                    class="flex min-h-20 cursor-pointer items-center gap-3.5 rounded-[20px] border border-line bg-surface p-4 text-left text-ink hover:bg-raised">
                    <span class="flex size-12 flex-none items-center justify-center rounded-[15px] bg-raised text-ink"><x-glyph name="sliders" /></span>
                    <span class="flex flex-col gap-0.5">
                        <span class="text-base font-bold">Geräte &amp; Fokus anpassen</span>
                        <span class="text-[13px] text-muted">Heute gezielt wählen</span>
                    </span>
                </button>
            </div>
        </div>

        <div class="flex flex-col gap-5">
            {{-- Heutiger Ablauf --}}
            <section class="card p-[22px]" aria-labelledby="flow-title">
                <div class="mb-4 flex items-baseline justify-between">
                    <h3 id="flow-title" class="m-0 text-xl font-extrabold tracking-[-0.01em]">Heutiger Ablauf</h3>
                    <span class="text-sm font-bold text-muted">{{ count($plan->phases) }} Phasen · {{ $plan->minutes }} Min.</span>
                </div>
                <ol class="m-0 grid list-none grid-cols-[repeat(auto-fit,minmax(min(100%,230px),1fr))] gap-2.5 p-0">
                    @foreach ($plan->phases as $i => $phase)
                        <li class="flex items-center gap-3.5 rounded-[18px] bg-raised p-3.5">
                            <span class="flex size-[38px] flex-none items-center justify-center rounded-full border border-line bg-surface text-[15px] font-extrabold">{{ $i + 1 }}</span>
                            <span class="flex min-w-0 flex-1 flex-col gap-px">
                                <span class="text-base font-bold">{{ $phase['name'] }}</span>
                                <span class="text-[13px] leading-[1.35] text-muted">{{ $phase['description'] }}</span>
                            </span>
                            <span class="flex-none text-[15px] font-extrabold">{{ $phase['minutes'] }}′<span class="sr-only"> Minuten</span></span>
                        </li>
                    @endforeach
                </ol>
            </section>

            {{-- Equipment-Schnellzugriff (Tablet/Desktop) --}}
            <section class="card hidden p-[22px] tab:block" aria-labelledby="gear-title">
                <div class="mb-4 flex items-baseline justify-between">
                    <h3 id="gear-title" class="m-0 text-xl font-extrabold tracking-[-0.01em]">Equipment-Schnellzugriff</h3>
                    <a href="{{ route('profile') }}" class="text-sm font-bold">Verwalten</a>
                </div>
                <ul class="m-0 grid list-none grid-cols-[repeat(auto-fit,minmax(min(100%,130px),1fr))] gap-2.5 p-0">
                    @foreach ($equipment as $item)
                        @php($on = in_array($item->slug, $planSlugs, true))
                        @php($has = in_array($item->slug, $owned, true))
                        <li class="flex flex-col gap-1.5 rounded-[18px] p-3.5 {{ $on ? 'border border-brand bg-brand-soft text-brand-ink' : 'border border-transparent bg-raised text-muted opacity-75' }}">
                            <x-glyph :d="$item->glyph" :size="26" />
                            <span class="text-sm font-bold leading-[1.25]">{{ $item->short_name }}</span>
                            <span class="text-xs text-muted">{{ $on ? 'Heute dabei' : ($has ? 'Heute nicht' : 'Nicht vorhanden') }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>

        {{-- Overlay: Geräte & Fokus anpassen (Mobil: Bottom-Sheet, sonst Drawer) --}}
        <template x-teleport="body">
            <div x-show="sheet" x-cloak class="fixed inset-0 z-50">
                <div class="absolute inset-0 bg-scrim" @click="sheet = false" aria-hidden="true"></div>
                <div role="dialog" aria-modal="true" aria-labelledby="sheet-title" x-trap.noscroll="sheet"
                    class="no-scrollbar absolute inset-x-0 bottom-0 max-h-[90%] overflow-y-auto overflow-x-hidden rounded-t-[28px] border-t border-line bg-surface px-5 pb-7 pt-[22px] shadow-panel tab:inset-y-0 tab:left-auto tab:right-0 tab:max-h-none tab:w-[480px] tab:max-w-full tab:rounded-none tab:border-l tab:border-t-0 tab:p-7 tab:pb-8">
                    <form method="POST" action="{{ route('today.options') }}" class="flex flex-col gap-5">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="adjust" value="1">
                        <div class="flex items-center justify-between gap-3">
                            <h2 id="sheet-title" class="m-0 text-2xl font-extrabold tracking-[-0.02em]">Geräte &amp; Fokus anpassen</h2>
                            <button type="button" @click="sheet = false" aria-label="Schließen" class="flex size-12 flex-none cursor-pointer items-center justify-center rounded-full border-0 bg-raised text-ink">
                                <x-glyph name="x" :size="22" :stroke="2.2" />
                            </button>
                        </div>

                        <fieldset class="m-0 flex flex-col gap-2.5 border-0 p-0">
                            <legend class="eyebrow mb-2.5">Fokus für heute</legend>
                            @foreach ($plans as $key => $p)
                                <label class="flex min-h-[72px] w-full cursor-pointer items-center gap-3.5 rounded-[18px] px-4 py-3 text-ink has-[:focus-visible]:outline-3 has-[:focus-visible]:outline-brand-hi"
                                    :class="focus === '{{ $key }}' ? 'border border-brand bg-brand-soft' : 'border border-line bg-surface'">
                                    <input type="radio" name="day_type" value="{{ $key }}" class="sr-only" x-model="focus" @change="gear = defaults[focus] ?? []" aria-label="Tag {{ $key }}: {{ $p['title'] }}">
                                    <span class="flex size-11 flex-none items-center justify-center rounded-full font-extrabold"
                                        :class="focus === '{{ $key }}' ? 'bg-brand text-white' : 'bg-raised text-ink'">{{ $key }}</span>
                                    <span class="flex flex-1 flex-col gap-px">
                                        <span class="text-base font-bold">{{ $p['title'] }}</span>
                                        <span class="text-[13px] text-muted">{{ collect($p['phases'])->sum('minutes') }} Min. · {{ $p['subtitle'] }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </fieldset>

                        <fieldset class="m-0 flex flex-col gap-2.5 border-0 p-0">
                            <legend class="eyebrow mb-2.5">Heute nutzen</legend>
                            @if ($owned === [])
                                <p class="m-0 text-sm text-muted">Du hast noch keine Geräte ausgewählt. <a href="{{ route('profile') }}" class="font-bold">Im Profil hinzufügen</a></p>
                            @endif
                            <div class="flex flex-wrap gap-2">
                                @foreach ($equipment->whereIn('slug', $owned) as $item)
                                    <label class="chip h-12 pl-3 has-[:focus-visible]:outline-3 has-[:focus-visible]:outline-brand-hi" :class="gear.includes('{{ $item->slug }}') && 'is-active'">
                                        <input type="checkbox" name="equipment[]" value="{{ $item->slug }}" class="sr-only" x-model="gear">
                                        <x-glyph :d="$item->glyph" :size="20" />{{ $item->short_name }}
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>

                        <fieldset class="m-0 flex flex-col gap-2.5 border-0 p-0">
                            <legend class="eyebrow mb-1">Körperbereich-Fokus (optional)</legend>
                            <p class="m-0 mb-1 text-[13px] text-muted">Passende Übungen werden bevorzugt – die 4 Phasen bleiben.</p>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($regions as $region)
                                    <label class="chip h-12 has-[:focus-visible]:outline-3 has-[:focus-visible]:outline-brand-hi" :class="regions.includes('{{ $region->slug }}') && 'is-active'">
                                        <input type="checkbox" name="regions[]" value="{{ $region->slug }}" class="sr-only" x-model="regions">
                                        {{ $region->short_name }}
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>

                        <button type="submit" class="btn-primary">Übernehmen</button>
                        @if ($options->dayType !== null || $options->equipment !== null || $options->regions !== [])
                            <button type="submit" name="reset" value="1" class="btn-ghost">Zurück zum Tagesvorschlag</button>
                        @endif
                    </form>
                </div>
            </div>
        </template>
    </div>
</x-layouts.app>
