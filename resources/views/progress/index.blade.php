@php
    $belt = $summary['belt'];
    $subtitle = $belt['next'] ? 'Dein Weg zum '.$belt['next']['dative'] : 'Schwarzer Gürtel erreicht';
    $stats = [
        ['v' => $summary['stats']['week_count'], 'l' => 'Trainings diese Woche', 'c' => 'text-jade-ink'],
        ['v' => $summary['stats']['week_minutes'], 'l' => 'Aktive Minuten', 'c' => 'text-ink'],
        ['v' => $summary['stats']['longest_streak'], 'l' => 'Längste Serie (Tage)', 'c' => 'text-gold-ink'],
    ];
    $cal = $summary['calendar'];
@endphp
<x-layouts.app title="Fortschritt" :subtitle="$subtitle" active="progress">
    <div class="mx-auto grid max-w-[1120px] grid-cols-[repeat(auto-fit,minmax(min(100%,340px),1fr))] items-start gap-5">

        {{-- Gürtel-Pfad --}}
        <section class="card col-span-full flex flex-col gap-5 p-6" aria-labelledby="belt-title">
            <div class="flex flex-wrap items-baseline justify-between gap-3">
                <h2 id="belt-title" class="m-0 text-[22px] font-extrabold tracking-[-0.01em]">Dein Gürtel-Pfad</h2>
                <span class="text-sm font-bold text-muted">Aktuell: {{ $belt['current']['long'] }} · {{ $belt['current']['kyu'] }}</span>
            </div>
            <ol class="m-0 grid list-none grid-cols-7 gap-1.5 p-0 tab:gap-3.5">
                @foreach ($belts as $i => $b)
                    @php($current = $i === $belt['level'])
                    <li class="flex flex-col items-center gap-2.5" @if ($current) aria-current="step" @endif>
                        <span class="h-5 w-full rounded-[5px] border border-[rgba(128,128,128,.4)] {{ $b['swatch'] }} {{ $current ? 'shadow-[0_0_0_3px_var(--surface),0_0_0_5px_var(--red)]' : ($i < $belt['level'] ? '' : 'opacity-50') }}" aria-hidden="true"></span>
                        <span class="text-[11.5px] tab:text-sm {{ $current ? 'font-extrabold text-brand-ink' : 'font-semibold text-muted' }}">{{ $b['name'] }}</span>
                    </li>
                @endforeach
            </ol>
            <div class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,300px),1fr))] items-end gap-[18px]">
                <div class="flex flex-col gap-2.5">
                    <span class="text-[38px] font-extrabold leading-none tracking-[-0.02em] text-gold-ink">
                        {{ $belt['xp_in_level'] }}<span class="text-lg font-bold text-muted"> / {{ $belt['xp_for_level'] }} XP</span>
                    </span>
                    <div class="h-4 overflow-hidden rounded-full bg-raised" role="progressbar" aria-label="XP bis zum nächsten Gürtel" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $belt['percent'] }}">
                        <div class="h-full rounded-full bg-gold" style="width: {{ $belt['percent'] }}%"></div>
                    </div>
                    <span class="text-[13px] text-muted">Gesamt: {{ $belt['xp'] }} Dojo-XP</span>
                </div>
                @if ($belt['next'])
                    <div class="flex flex-col gap-0.5 rounded-[18px] bg-gold-soft px-4 py-3.5">
                        <span class="text-xs font-bold uppercase tracking-[0.08em] text-gold-ink">Nächster Meilenstein</span>
                        <span class="text-base font-bold">{{ $belt['next']['long'] }} in {{ $belt['xp_to_next'] }} XP · ca. {{ $summary['units_to_next'] }} {{ $summary['units_to_next'] === 1 ? 'Einheit' : 'Einheiten' }}</span>
                    </div>
                @endif
            </div>
        </section>

        <div class="flex flex-col gap-5">
            {{-- Kennzahlen --}}
            <ul class="m-0 grid list-none grid-cols-[repeat(auto-fit,minmax(min(100%,140px),1fr))] gap-3 p-0">
                @foreach ($stats as $s)
                    <li class="flex flex-col gap-1 rounded-[22px] border border-line bg-surface p-[18px]">
                        <span class="text-4xl font-extrabold leading-[1.1] tracking-[-0.02em] {{ $s['c'] }}">{{ $s['v'] }}</span>
                        <span class="text-sm font-semibold leading-[1.3] text-muted">{{ $s['l'] }}</span>
                    </li>
                @endforeach
            </ul>

            {{-- Trainings pro Woche --}}
            <section class="card p-[22px]" aria-labelledby="weeks-title">
                <h2 id="weeks-title" class="m-0 mb-1 text-lg font-extrabold">Trainings pro Woche</h2>
                <span class="text-sm text-muted">Letzte 8 Wochen · Ziel: {{ config('katafit.weekly_goal') }}</span>
                <div class="mt-4 grid h-[120px] grid-cols-8 items-end gap-2" role="img"
                    aria-label="Trainings pro Woche: {{ collect($summary['weeks'])->map(fn ($w) => $w['label'].' '.$w['count'])->implode(', ') }}">
                    @foreach ($summary['weeks'] as $w)
                        <div class="rounded-lg {{ $w['current'] ? 'bg-brand' : 'bg-jade opacity-75' }} {{ $w['count'] === 0 ? 'min-h-1 opacity-30' : '' }}"
                            style="height: {{ round($w['count'] / $summary['week_max'] * 100) }}%"></div>
                    @endforeach
                </div>
                <div class="mt-2 grid grid-cols-8 gap-2" aria-hidden="true">
                    @foreach ($summary['weeks'] as $w)
                        <span class="text-center text-xs font-semibold text-muted">{{ $w['label'] }}</span>
                    @endforeach
                </div>
            </section>
        </div>

        {{-- Kalender & Historie --}}
        <section class="card flex flex-col gap-4 p-[22px]" aria-labelledby="cal-title">
            <div class="flex items-baseline justify-between">
                <h2 id="cal-title" class="m-0 text-lg font-extrabold">{{ $cal['title'] }}</h2>
                <span class="text-sm font-bold text-jade-ink">{{ $cal['count'] }} {{ $cal['count'] === 1 ? 'Einheit' : 'Einheiten' }}</span>
            </div>
            <div class="grid grid-cols-7 gap-1 text-center">
                @foreach (['Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa', 'So'] as $d)
                    <span class="pb-1 text-xs font-bold text-muted" aria-hidden="true">{{ $d }}</span>
                @endforeach
                @for ($i = 0; $i < $cal['leading_blanks']; $i++)
                    <span class="h-[46px]" aria-hidden="true"></span>
                @endfor
                @foreach ($cal['days'] as $day)
                    <div class="flex h-[46px] flex-col items-center justify-center gap-px rounded-xl border-2 text-sm font-semibold
                        {{ $day['today'] ? 'border-brand' : 'border-transparent' }}
                        {{ $day['letter'] ? 'bg-jade-soft text-jade-ink' : ($day['future'] ? 'text-muted opacity-60' : 'text-ink') }}"
                        @if ($day['letter']) aria-label="{{ $day['day'] }}. – Einheit {{ $day['letter'] }}" @else aria-hidden="true" @endif>
                        <span>{{ $day['day'] }}</span>
                        <span class="text-[11px] font-extrabold leading-none">{{ $day['letter'] }}</span>
                    </div>
                @endforeach
            </div>
            <div class="flex flex-col gap-2">
                <h3 class="eyebrow m-0">Zuletzt</h3>
                @forelse ($summary['recent'] as $r)
                    <div class="flex items-center gap-3 rounded-2xl bg-raised px-3.5 py-3">
                        <span class="flex size-10 flex-none items-center justify-center rounded-xl bg-jade-soft font-extrabold text-jade-ink">{{ $r['letter'] }}</span>
                        <span class="flex min-w-0 flex-1 flex-col">
                            <span class="text-[15px] font-bold">{{ $r['title'] }}</span>
                            <span class="text-[13px] text-muted">{{ $r['subtitle'] }}</span>
                        </span>
                        @if ($r['joint'])
                            <span class="text-[13px] font-bold text-jade-ink">Gelenke {{ $r['joint'] }}/5</span>
                        @endif
                    </div>
                @empty
                    <p class="m-0 rounded-2xl bg-raised p-4 text-sm text-muted">Noch keine Einheit abgeschlossen. <a href="{{ route('home') }}" class="font-bold">Jetzt starten</a></p>
                @endforelse
            </div>
        </section>
    </div>
</x-layouts.app>
