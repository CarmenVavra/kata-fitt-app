{{-- Einfaches Seitenlayout für Rechtstexte & Offline-Seite (ohne Navigation) --}}
@props(['title'])
<x-layouts.base :title="$title">
    <div class="relative min-h-dvh">
        <x-theme-toggle class="absolute right-4 top-3.5 z-10 tab:right-8 tab:top-6" />
        <main id="inhalt" class="mx-auto flex max-w-[760px] flex-col gap-6 px-5 pb-12 pt-[72px] tab:px-10">
            <div class="flex items-center justify-between gap-4">
                <x-logo size="sm" />
            </div>
            <a href="{{ auth()->check() ? route('home') : route('login') }}" class="inline-flex min-h-12 items-center gap-1.5 self-start text-[15px] font-bold text-muted">
                <x-glyph name="back" :size="20" :stroke="2.2" />
                Zurück zu KataFit
            </a>
            <article class="card flex flex-col gap-4 p-6 text-base leading-[1.6] tab:p-8 [&_h2]:m-0 [&_h2]:mt-4 [&_h2]:text-xl [&_h2]:font-extrabold [&_p]:m-0 [&_ul]:m-0 [&_ul]:pl-5">
                <h1 class="m-0 text-[34px] font-extrabold leading-[1.1] tracking-[-0.025em]">{{ $title }}</h1>
                {{ $slot }}
            </article>
        </main>
    </div>
</x-layouts.base>
