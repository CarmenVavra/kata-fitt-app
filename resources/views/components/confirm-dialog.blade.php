{{--
    Eigener Bestätigungsdialog (statt window.confirm).
    Verwendung:
    <x-confirm-dialog :action="route(...)" method="POST" title="…" confirm="Ja">
        <x-slot:trigger>…Button-Inhalt…</x-slot:trigger>
        Beschreibung
    </x-confirm-dialog>
--}}
@props(['action', 'method' => 'POST', 'title', 'confirm' => 'Bestätigen', 'cancel' => 'Abbrechen', 'triggerClass' => '', 'triggerLabel' => null, 'open' => false])
@php($id = 'dlg-'.\Illuminate\Support\Str::random(6))
<div x-data="{ open: @js((bool) $open) }" @keydown.escape.window="open = false" {{ $attributes->only('class') }}>
    <button type="button" class="{{ $triggerClass }}" @click="open = true" @if ($triggerLabel) aria-label="{{ $triggerLabel }}" @endif>
        {{ $trigger }}
    </button>

    <template x-teleport="body">
        <div x-show="open" x-cloak class="fixed inset-0 z-[60] flex items-end justify-center p-0 tab:items-center tab:p-6">
            <div class="absolute inset-0 bg-scrim" @click="open = false" aria-hidden="true"></div>
            <div role="alertdialog" aria-modal="true" aria-labelledby="{{ $id }}-title" aria-describedby="{{ $id }}-desc"
                x-trap.noscroll="open"
                class="relative flex w-full flex-col gap-5 rounded-t-[28px] border border-line bg-surface px-5 pb-7 pt-6 shadow-panel tab:max-w-md tab:rounded-[26px] tab:p-7">
                <h2 id="{{ $id }}-title" class="m-0 text-2xl font-extrabold tracking-[-0.02em]">{{ $title }}</h2>
                <div id="{{ $id }}-desc" class="text-base leading-[1.5] text-muted">{{ $slot }}</div>
                <form method="POST" action="{{ $action }}" class="flex flex-col gap-2">
                    @csrf
                    @if (strtoupper($method) !== 'POST')
                        @method($method)
                    @endif
                    {{ $fields ?? '' }}
                    <button type="submit" class="btn-primary">{{ $confirm }}</button>
                    <button type="button" class="btn-ghost" @click="open = false">{{ $cancel }}</button>
                </form>
            </div>
        </div>
    </template>
</div>
