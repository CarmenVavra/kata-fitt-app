{{--
    Fitness-Stufe (1–10), sanfter Modus und Beschwerden-Bereiche.
    Wird in Registrierung und Profil genutzt – Werte gehen als normale Formularfelder mit.
--}}
@props(['level' => \App\Support\FitnessLevels::DEFAULT, 'gentle' => false, 'joints' => [], 'bag' => 'default', 'prefix' => 'fit'])
@php
    $errorBag = $errors->getBag($bag);
    $bands = \App\Support\FitnessLevels::all();
@endphp
<div x-data="{ level: {{ (int) $level }}, gentle: @js((bool) $gentle), bands: @js($bands) }" {{ $attributes->class('flex flex-col gap-6') }}>
    {{-- Stufe --}}
    <div class="flex flex-col gap-3">
        <div class="flex items-baseline justify-between gap-3">
            <label for="{{ $prefix }}-level" class="field-label">Wie aktiv bist du?</label>
            <span class="text-[15px] font-extrabold text-brand-ink" aria-hidden="true">Stufe <span x-text="level">{{ $level }}</span> von 10</span>
        </div>
        <input id="{{ $prefix }}-level" name="fitness_level" type="range" min="1" max="10" step="1" x-model.number="level" value="{{ $level }}"
            :aria-valuetext="'Stufe ' + level + ': ' + bands[level].label"
            aria-describedby="{{ $prefix }}-level-hint"
            class="h-11 w-full cursor-pointer accent-[var(--red)]">
        <div class="flex justify-between text-[13px] font-semibold text-muted" aria-hidden="true">
            <span>1 · wenig aktiv</span><span>10 · sehr sportlich</span>
        </div>
        <p id="{{ $prefix }}-level-hint" class="m-0 rounded-2xl bg-raised px-4 py-3 text-[15px] leading-[1.45]">
            <strong x-text="bands[level].label">{{ $bands[$level]['label'] }}</strong> –
            <span x-text="bands[level].hint">{{ $bands[$level]['hint'] }}</span>
            <span class="mt-1 block text-[13px] text-muted">Bestimmt, wie fordernd deine ersten Übungen sind. Mit jedem Gürtel kommen schwerere dazu.</span>
        </p>
        @if ($errorBag->has('fitness_level'))<p class="field-error" role="alert">{{ $errorBag->first('fitness_level') }}</p>@endif
    </div>

    {{-- Sanfter Modus --}}
    <div class="flex flex-col gap-2">
        <input type="hidden" name="gentle_mode" :value="gentle ? 1 : 0" value="{{ $gentle ? 1 : 0 }}">
        <button type="button" role="switch" :aria-checked="gentle ? 'true' : 'false'" @click="gentle = !gentle" aria-describedby="{{ $prefix }}-gentle-hint"
            class="flex min-h-16 w-full cursor-pointer items-center gap-3.5 rounded-[18px] border border-line bg-surface px-4 py-2 text-left text-ink">
            <span class="flex flex-1 flex-col gap-px">
                <span class="text-base font-semibold">Sanfter Modus</span>
                <span id="{{ $prefix }}-gentle-hint" class="text-[13px] text-muted">Keine Sprünge, nur leichte Übungen, längere Pausen und Aufwärmen</span>
            </span>
            <x-switch on="gentle" />
        </button>
    </div>

    {{-- Beschwerden --}}
    <fieldset class="m-0 flex flex-col gap-2 border-0 p-0">
        <legend class="field-label mb-1 p-0">Diese Bereiche schonen (optional)</legend>
        <p class="m-0 mb-1 text-[13px] text-muted">Übungen, die sie stark belasten, bekommst du dann nicht vorgeschlagen.</p>
        <div class="flex flex-wrap gap-2">
            @foreach (\App\Enums\JointArea::cases() as $joint)
                <label class="chip relative has-[:checked]:border-brand has-[:checked]:bg-brand-soft has-[:checked]:text-brand-ink has-[:focus-visible]:outline-3 has-[:focus-visible]:outline-brand-hi">
                    <input type="checkbox" name="joint_limits[]" value="{{ $joint->value }}" class="sr-only" @checked(in_array($joint->value, $joints, true))>
                    {{ $joint->label() }}
                </label>
            @endforeach
        </div>
        @if ($errorBag->has('joint_limits.*') || $errorBag->has('joint_limits'))<p class="field-error" role="alert">Bitte wähle nur Bereiche aus der Liste.</p>@endif
    </fieldset>
</div>
