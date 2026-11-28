@props(['title'])
@php
    $rotation = collect(config('katafit.plans'))->map(fn ($p, $k) => ['l' => $k, 't' => $p['title'], 's' => $p['subtitle']]);
    $belts = config('katafit.belts');
@endphp
<x-layouts.base :title="$title">
    <div class="relative grid min-h-dvh grid-cols-[minmax(0,1fr)] desk:grid-cols-[minmax(0,1.05fr)_minmax(0,1fr)]">

        {{-- Desktop: Brand-Panel --}}
        <aside class="relative hidden flex-col justify-between gap-10 overflow-hidden border-r border-line bg-surface p-14 desk:flex" aria-label="Über KataFit">
            <div class="absolute -right-40 -top-40 size-[480px] rounded-full border-[44px] border-brand-soft" aria-hidden="true"></div>
            <div class="absolute -right-[60px] -top-[60px] size-[280px] rounded-full border-2 border-brand-soft" aria-hidden="true"></div>
            <x-logo size="lg" class="relative gap-3.5" />
            <div class="relative flex max-w-[560px] flex-col gap-5">
                <p class="m-0 text-[52px] font-extrabold leading-[1.05] tracking-[-0.03em]">Weniger entscheiden.<br>Mehr trainieren.</p>
                <p class="m-0 text-[19px] leading-normal text-muted">Alle ein bis zwei Tage eine Einheit. KataFit wählt für dich: Karate, Kraft oder Dehnen.</p>
                <ul class="m-0 mt-2 flex list-none flex-col gap-2.5 p-0">
                    @foreach ($rotation as $r)
                        <li class="flex items-center gap-4 rounded-[18px] bg-raised px-[18px] py-3.5">
                            <span class="flex size-11 flex-none items-center justify-center rounded-full bg-brand font-extrabold text-white">{{ $r['l'] }}</span>
                            <span class="flex flex-col"><span class="text-[17px] font-bold">{{ $r['t'] }}</span><span class="text-sm text-muted">{{ $r['s'] }}</span></span>
                        </li>
                    @endforeach
                </ul>
            </div>
            <div class="relative grid max-w-[560px] grid-cols-7 gap-1.5" aria-hidden="true">
                @foreach ($belts as $i => $belt)
                    <div class="h-3.5 rounded-[4px] border border-[rgba(128,128,128,.4)] {{ $belt['swatch'] }} {{ $i === 0 ? '' : 'opacity-50' }}"></div>
                @endforeach
            </div>
        </aside>

        <main id="inhalt" class="flex items-start justify-center px-5 pb-8 pt-[68px] tab:items-center tab:px-10 tab:py-[72px] desk:px-12 desk:py-16">
            <div class="w-full tab:max-w-[500px] desk:max-w-[440px]">
                <x-logo class="mb-7 desk:hidden" />
                @if (session('status'))
                    <x-alert class="mb-5">{{ session('status') }}</x-alert>
                @endif
                {{ $slot }}
                <p class="mt-10 flex justify-center gap-4 text-[13px] text-muted">
                    <a href="{{ route('legal.imprint') }}" class="text-muted">Impressum</a>
                    <span aria-hidden="true">·</span>
                    <a href="{{ route('legal.privacy') }}" class="text-muted">Datenschutz</a>
                </p>
            </div>
        </main>

        <x-theme-toggle class="absolute right-4 top-3.5 z-10 tab:right-8 tab:top-6" />
    </div>
</x-layouts.base>
