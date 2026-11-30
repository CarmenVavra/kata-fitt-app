@props(['title', 'subtitle' => null, 'active' => null, 'pageTitle' => null])
@php
    $nav = [
        ['id' => 'home', 'route' => 'home', 'label' => 'Heute', 'long' => 'Heute', 'glyph' => 'home'],
        ['id' => 'library', 'route' => 'library', 'label' => 'Dojo', 'long' => 'Übungen & Dojo', 'glyph' => 'list'],
        ['id' => 'progress', 'route' => 'progress', 'label' => 'Fortschritt', 'long' => 'Fortschritt', 'glyph' => 'chart'],
        ['id' => 'profile', 'route' => 'profile', 'label' => 'Profil', 'long' => 'Profil & Geräte', 'glyph' => 'user'],
    ];
    // Verwaltung nur in Sidebar/Rail – mobil über das Profil erreichbar (Bottom-Bar bleibt bei vier Einträgen)
    $sideNav = ($layoutUser['is_admin'] ?? false)
        ? [...$nav, ['id' => 'admin', 'route' => 'admin.index', 'label' => 'Verwaltung', 'long' => 'Verwaltung', 'glyph' => 'shield']]
        : $nav;
@endphp
<x-layouts.base :title="$pageTitle ?? $title" class="app-shell">
    {{-- App-Rahmen füllt exakt den Bildschirm; nur <main> scrollt, Navigation bleibt stehen --}}
    <div class="fixed inset-0 flex overflow-hidden">

        {{-- Desktop: Sidebar 264 px --}}
        <aside class="hidden w-[264px] flex-none flex-col gap-1.5 border-r border-line bg-surface px-4 py-6 desk:flex" aria-label="Hauptnavigation">
            <x-logo size="sm" class="px-2 pb-6" />
            <nav class="flex flex-col gap-1.5">
                @foreach ($sideNav as $item)
                    @php($on = $active === $item['id'])
                    <a href="{{ route($item['route']) }}" @if ($on) aria-current="page" @endif
                        class="flex h-[54px] items-center gap-3.5 rounded-2xl px-4 text-base hover:no-underline {{ $on ? 'bg-brand-soft font-extrabold text-brand-ink hover:text-brand-ink' : 'font-semibold text-ink hover:bg-raised hover:text-ink' }}">
                        <x-glyph :name="$item['glyph']" :size="22" />
                        <span>{{ $item['long'] }}</span>
                    </a>
                @endforeach
            </nav>
            <div class="flex-1"></div>
            <a href="{{ route('profile') }}" class="flex items-center gap-3 rounded-2xl bg-raised p-3 text-ink hover:text-ink hover:no-underline">
                <span class="flex size-11 items-center justify-center rounded-full bg-brand-soft font-extrabold text-brand-ink" aria-hidden="true">{{ $layoutUser['initials'] }}</span>
                <span class="flex min-w-0 flex-col gap-0.5">
                    <span class="truncate font-bold">{{ $layoutUser['name'] }}</span>
                    <span class="text-[13px] text-muted">{{ $layoutUser['belt']['long'] }} · {{ $layoutUser['belt']['kyu'] }}</span>
                </span>
            </a>
        </aside>

        {{-- Tablet: Rail 96 px --}}
        <aside class="hidden w-24 flex-none flex-col items-center gap-2 border-r border-line bg-surface px-3 py-5 tab:flex desk:hidden" aria-label="Hauptnavigation">
            <x-logo :wordmark="false" class="mb-4" />
            <nav class="flex flex-col items-center gap-2">
                @foreach ($sideNav as $item)
                    @php($on = $active === $item['id'])
                    <a href="{{ route($item['route']) }}" @if ($on) aria-current="page" @endif
                        class="flex h-[72px] w-[76px] flex-col items-center justify-center gap-[5px] rounded-[18px] text-xs hover:no-underline {{ $on ? 'bg-brand-soft font-extrabold text-brand-ink hover:text-brand-ink' : 'font-semibold text-muted hover:bg-raised hover:text-ink' }}">
                        <x-glyph :name="$item['glyph']" />
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>
        </aside>

        <div class="flex min-h-0 min-w-0 flex-1 flex-col">
            {{-- Mobil: zweizeilige Kopfzeile --}}
            <header class="flex flex-none flex-col gap-3 px-4 pb-1 pt-4 tab:hidden">
                <div class="flex items-center gap-3">
                    <div class="min-w-0 flex-1">
                        @if ($subtitle)<p class="m-0 text-sm font-medium text-muted">{{ $subtitle }}</p>@endif
                        <h1 class="m-0 text-[25px] font-extrabold leading-[1.15] tracking-[-0.02em]">{{ $title }}</h1>
                    </div>
                    <x-theme-toggle />
                </div>
                <div class="flex flex-wrap gap-2">
                    <x-status-badges :belt="$layoutUser['belt']" :streak="$layoutUser['streak']" compact />
                </div>
            </header>

            {{-- Tablet/Desktop: einzeilige Kopfzeile --}}
            {{-- Titel behält mind. 300 px; reicht der Platz nicht, rutschen Gürtel/Serie/Theme in die nächste Zeile --}}
            <header class="hidden flex-none flex-wrap items-center gap-x-3.5 gap-y-3 px-8 pt-6 tab:flex desk:px-10 desk:pt-7">
                <div class="min-w-[min(100%,300px)] flex-1">
                    @if ($subtitle)<p class="m-0 text-[15px] font-medium text-muted">{{ $subtitle }}</p>@endif
                    <h1 class="m-0 text-[32px] font-extrabold leading-[1.15] tracking-[-0.02em]">{{ $title }}</h1>
                </div>
                <div class="flex flex-none flex-wrap items-center gap-3.5">
                    <x-status-badges :belt="$layoutUser['belt']" :streak="$layoutUser['streak']" />
                    <x-theme-toggle />
                </div>
            </header>

            <main id="inhalt" tabindex="-1" class="no-scrollbar relative min-h-0 flex-1 overflow-y-auto overflow-x-hidden overscroll-y-contain px-4 pb-6 pt-4 tab:px-8 tab:pb-8 tab:pt-6 desk:px-10 desk:pb-10 desk:pt-7">
                @if (session('status'))
                    <x-alert class="mx-auto mb-5 max-w-[1120px]">{{ session('status') }}</x-alert>
                @endif

                {{ $slot }}

                <footer class="mx-auto mt-10 flex max-w-[1120px] justify-center gap-4 text-[13px] text-muted">
                    <a href="{{ route('legal.imprint') }}" class="text-muted">Impressum</a>
                    <span aria-hidden="true">·</span>
                    <a href="{{ route('legal.privacy') }}" class="text-muted">Datenschutz</a>
                </footer>
            </main>

            {{-- Mobil: Bottom-Bar --}}
            <nav class="flex flex-none gap-1 border-t border-line bg-surface px-2 pb-[max(14px,env(safe-area-inset-bottom))] pt-2 tab:hidden" aria-label="Hauptnavigation">
                @foreach ($nav as $item)
                    @php($on = $active === $item['id'])
                    <a href="{{ route($item['route']) }}" @if ($on) aria-current="page" @endif
                        class="flex h-[60px] flex-1 flex-col items-center justify-center gap-1 rounded-2xl text-[13px] hover:no-underline {{ $on ? 'bg-brand-soft font-extrabold text-brand-ink hover:text-brand-ink' : 'font-semibold text-muted hover:text-ink' }}">
                        <x-glyph :name="$item['glyph']" />
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>
        </div>
    </div>

    {{ $overlays ?? '' }}
</x-layouts.base>
