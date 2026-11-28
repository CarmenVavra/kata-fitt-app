@php
    $mouths = ['M8 16.5 Q12 12.5 16 16.5', 'M8 16 Q12 14 16 16', 'M8.5 15.5h7', 'M8 14.5 Q12 18 16 14.5', 'M8 14 Q12 20 16 14'];
    $scales = [
        ['key' => 'joint_rating', 'model' => 'joint', 'label' => 'Gelenke', 'low' => 'steif / Schmerzen', 'high' => 'geschmeidig'],
        ['key' => 'energy_rating', 'model' => 'energy', 'label' => 'Energie', 'low' => 'erschöpft', 'high' => 'voller Energie'],
    ];
    $threshold = (int) config('katafit.gentle_threshold');
@endphp
<x-layouts.base title="Geschafft">
    <main id="inhalt" class="mx-auto grid min-h-dvh max-w-[1000px] grid-cols-[repeat(auto-fit,minmax(min(100%,400px),1fr))] content-center items-start gap-5 px-4 py-6 tab:px-8 desk:px-10">

        {{-- Erfolg --}}
        <section class="relative flex flex-col gap-[22px] overflow-hidden rounded-[28px] border border-line bg-surface px-6 py-7" aria-labelledby="done-title">
            <div class="absolute -top-[150px] left-1/2 -ml-[180px] size-[360px] rounded-full border-[34px] border-jade-soft" aria-hidden="true"></div>
            <div class="relative flex flex-col items-center gap-2.5 text-center">
                <div class="flex size-[84px] items-center justify-center rounded-full bg-jade text-on-jade" aria-hidden="true">
                    <x-glyph name="check" :size="44" :stroke="2.8" />
                </div>
                <h1 id="done-title" class="m-0 mt-2.5 text-[34px] font-extrabold leading-[1.1] tracking-[-0.025em]">Stark gemacht, {{ $user->first_name }}!</h1>
                <p class="m-0 text-balance text-[17px] text-muted">
                    Einheit {{ $workout->day_type }} · {{ $workout->title() }} · {{ $workout->planned_minutes }}&nbsp;Min.
                </p>
            </div>
            <div class="relative grid grid-cols-2 gap-3">
                <div class="flex flex-col gap-0.5 rounded-[20px] bg-gold-soft p-4">
                    <span class="text-[34px] font-extrabold leading-[1.1] tracking-[-0.02em] text-gold-ink">+{{ $workout->xp_earned }}</span>
                    <span class="text-sm font-bold text-gold-ink">Dojo-XP verdient</span>
                </div>
                <div class="flex flex-col gap-0.5 rounded-[20px] bg-jade-soft p-4">
                    <span class="flex items-center gap-1.5 text-[34px] font-extrabold leading-[1.1] tracking-[-0.02em] text-jade-ink">
                        <x-glyph name="flame" :size="28" />{{ $streak }}
                    </span>
                    <span class="text-sm font-bold text-jade-ink">{{ $streak === 1 ? 'Tag' : 'Tage' }} Serie{{ $workout->streak_increased ? ' · neu' : '' }}</span>
                </div>
            </div>
            <div class="relative flex flex-col gap-2.5">
                @if ($newBelt)
                    <x-alert tone="gold">Neuer Gürtel: {{ $belt['current']['long'] }} · {{ $belt['current']['kyu'] }}!</x-alert>
                @endif
                @if ($belt['next'])
                    <div class="flex items-baseline justify-between text-[15px] font-bold">
                        <span>{{ $belt['current']['name'] }} → {{ $belt['next']['name'] }} · {{ $belt['next']['kyu'] }}</span>
                        <span class="text-gold-ink">{{ $belt['xp_in_level'] }} / {{ $belt['xp_for_level'] }} XP</span>
                    </div>
                    <div class="h-4 overflow-hidden rounded-full bg-raised" role="progressbar" aria-label="Fortschritt zum nächsten Gürtel" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $belt['percent'] }}">
                        <div class="h-full rounded-full bg-gold" style="width: {{ $belt['percent'] }}%"></div>
                    </div>
                    <span class="text-sm text-muted">Noch {{ $belt['xp_to_next'] }} XP bis zum {{ $belt['next']['dative'] }}</span>
                @else
                    <x-alert tone="gold">Schwarzer Gürtel erreicht – Respekt! ({{ $belt['xp'] }} XP)</x-alert>
                @endif
            </div>
        </section>

        {{-- Gelenk- & Energie-Check --}}
        <section class="flex flex-col gap-[22px] rounded-[28px] border border-line bg-surface p-6" aria-labelledby="checkin-title"
            x-data="{ joint: {{ (int) old('joint_rating', $workout->joint_rating ?? 0) }}, energy: {{ (int) old('energy_rating', $workout->energy_rating ?? 0) }} }">
            <div>
                <h2 id="checkin-title" class="m-0 mb-1.5 text-2xl font-extrabold leading-[1.2] tracking-[-0.02em]">Wie fühlen sich deine Gelenke &amp; deine Energie heute an?</h2>
                <p class="m-0 text-[15px] text-muted">Ehrlich antworten hilft: Die nächste Einheit passt sich sanft an.</p>
            </div>
            <form method="POST" action="{{ route('workouts.check-in', $workout) }}" class="flex flex-col gap-[22px]">
                @csrf
                @foreach ($scales as $scale)
                    <fieldset class="m-0 flex flex-col gap-2.5 border-0 p-0">
                        <legend class="mb-2.5 text-base font-bold">{{ $scale['label'] }}</legend>
                        <div class="grid grid-cols-5 gap-2">
                            @for ($n = 1; $n <= 5; $n++)
                                <label class="flex h-[84px] cursor-pointer flex-col items-center justify-center gap-1 rounded-[18px] border-2 has-[:focus-visible]:outline-3 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-brand-hi"
                                    :class="{{ $scale['model'] }} === {{ $n }} ? 'border-brand bg-brand-soft text-brand-ink' : 'border-line bg-surface text-muted'">
                                    <input type="radio" name="{{ $scale['key'] }}" value="{{ $n }}" class="sr-only" x-model.number="{{ $scale['model'] }}"
                                        aria-label="{{ $scale['label'] }} {{ $n }} von 5">
                                    <svg viewBox="0 0 24 24" width="34" height="34" class="fill-none stroke-current" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <circle cx="12" cy="12" r="9.5"></circle><path d="M9 9.8h.01M15 9.8h.01"></path><path d="{{ $mouths[$n - 1] }}"></path>
                                    </svg>
                                    <span class="text-sm font-extrabold" aria-hidden="true">{{ $n }}</span>
                                </label>
                            @endfor
                        </div>
                        <div class="flex justify-between text-[13px] text-muted" aria-hidden="true"><span>{{ $scale['low'] }}</span><span>{{ $scale['high'] }}</span></div>
                        @error($scale['key'])<p class="m-0 text-[13px] font-semibold text-brand-ink" role="alert">{{ $message }}</p>@enderror
                    </fieldset>
                @endforeach

                <div x-show="joint > 0 && energy > 0" x-cloak role="status"
                    class="rounded-2xl px-4 py-3.5 text-[15px] font-semibold leading-[1.4]"
                    :class="(joint <= {{ $threshold }} || energy <= {{ $threshold }}) ? 'bg-gold-soft text-gold-ink' : 'bg-jade-soft text-jade-ink'"
                    x-text="(joint <= {{ $threshold }} || energy <= {{ $threshold }}) ? 'Verstanden. Wir planen die nächste Einheit etwas sanfter.' : 'Super. Die nächste Einheit läuft wie geplant.'"></div>

                <button type="submit" class="btn-primary" :disabled="!(joint > 0 && energy > 0)">Speichern &amp; fertig</button>
                <a href="{{ route('home') }}" class="btn-ghost flex items-center justify-center hover:no-underline">Ohne Check-in zurück</a>
            </form>
        </section>
    </main>
</x-layouts.base>
