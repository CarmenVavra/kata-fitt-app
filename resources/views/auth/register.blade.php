@php
    $accountFields = ['code', 'first_name', 'last_name', 'email', 'password', 'password_confirmation'];
    $trainingFields = ['fitness_level', 'gentle_mode', 'joint_limits', 'joint_limits.*', 'health_ack'];
    $startStep = match (true) {
        ! $errors->any(), $errors->hasAny($accountFields) => 1,
        $errors->hasAny($trainingFields) => 2,
        default => 3,
    };
    $selected = old('equipment', $equipment->pluck('slug')->all());
@endphp
<x-layouts.auth title="Registrieren">
    <div x-data="registerForm({ step: {{ $startStep }}, selected: @js(array_values($selected)) })">
        <form method="POST" action="{{ route('register.store') }}" class="flex flex-col gap-5" novalidate>
            @csrf
            <div class="flex items-center gap-2" aria-hidden="true">
                <span class="h-1.5 flex-1 rounded-full bg-brand"></span>
                <span class="h-1.5 flex-1 rounded-full" :class="step >= 2 ? 'bg-brand' : 'bg-raised'"></span>
                <span class="h-1.5 flex-1 rounded-full" :class="step === 3 ? 'bg-brand' : 'bg-raised'"></span>
                <span class="ml-1.5 text-[13px] font-bold text-muted">Schritt <span x-text="step">{{ $startStep }}</span> von 3</span>
            </div>
            <p class="sr-only" aria-live="polite" x-text="'Schritt ' + step + ' von 3'"></p>

            {{-- Schritt 1: Konto --}}
            <div class="flex flex-col gap-[18px]" x-show="step === 1" @if ($startStep !== 1) x-cloak @endif>
                <div>
                    <h1 class="m-0 mb-2 text-[34px] font-extrabold leading-[1.1] tracking-[-0.025em]" tabindex="-1">Konto erstellen</h1>
                    <p class="m-0 text-[17px] text-muted">In einer Minute startklar.</p>
                </div>
                <x-field label="Einladungscode" name="code" :value="$code" autocomplete="off" autocapitalize="characters" spellcheck="false" required maxlength="30"
                    placeholder="KATA-XXXX-XXXX" class="[&_input]:font-mono [&_input]:uppercase [&_input]:tracking-[0.08em]"
                    hint="KataFit ist nur auf Einladung nutzbar. Den Code bekommst du von der Admin-Person." x-bind:aria-invalid="errors.code ? 'true' : null" />
                <div class="grid grid-cols-[repeat(auto-fit,minmax(150px,1fr))] gap-3.5">
                    <x-field label="Vorname" name="first_name" autocomplete="given-name" required maxlength="80" x-bind:aria-invalid="errors.first_name ? 'true' : null" />
                    <x-field label="Name" name="last_name" autocomplete="family-name" required maxlength="80" x-bind:aria-invalid="errors.last_name ? 'true' : null" />
                </div>
                <x-field label="E-Mail-Adresse" name="email" type="email" autocomplete="email" inputmode="email" required maxlength="255" x-bind:aria-invalid="errors.email ? 'true' : null" />
                <x-field label="Passwort" name="password" type="password" autocomplete="new-password" required minlength="8" hint="Mindestens 8 Zeichen" x-bind:aria-invalid="errors.password ? 'true' : null" />
                <x-field label="Passwort bestätigen" name="password_confirmation" type="password" autocomplete="new-password" required minlength="8" x-bind:aria-invalid="errors.password_confirmation ? 'true' : null">
                    <p class="m-0 text-[13px] font-semibold text-brand-ink" role="alert" x-show="errors.password_confirmation" x-text="errors.password_confirmation" x-cloak></p>
                </x-field>
                <p class="m-0 text-[13px] font-semibold text-brand-ink" role="alert" x-show="Object.keys(errors).length && !errors.password_confirmation" x-cloak>
                    Bitte fülle alle Felder korrekt aus.
                </p>
                <button type="button" class="btn-primary" @click="toStep2()">
                    Weiter
                    <x-glyph name="arrow" :size="22" :stroke="2.2" />
                </button>
                <p class="m-0 text-center text-base text-muted">Schon ein Konto? <a href="{{ route('login') }}" class="font-bold">Anmelden</a></p>
            </div>

            {{-- Schritt 2: Training (Stufe, sanfter Modus, Beschwerden, Gesundheitshinweis) --}}
            <div class="flex flex-col gap-[18px]" x-show="step === 2" @if ($startStep !== 2) x-cloak @endif>
                <div>
                    <h1 class="m-0 mb-2 text-[34px] font-extrabold leading-[1.1] tracking-[-0.025em]" tabindex="-1">Dein Training</h1>
                    <p class="m-0 text-[17px] text-muted">So passen wir die Übungen an dich an. Alles später im Profil änderbar.</p>
                </div>
                <x-fitness-fields :level="(int) old('fitness_level', \App\Support\FitnessLevels::DEFAULT)" :gentle="(bool) old('gentle_mode', false)"
                    :joints="(array) old('joint_limits', [])" prefix="reg-fit" />
                <label class="flex cursor-pointer items-start gap-3 rounded-[18px] border border-line bg-surface p-4 text-[15px] leading-[1.45]"
                    :class="errors.health_ack && 'border-brand'">
                    <input type="checkbox" name="health_ack" value="1" class="mt-0.5 size-6 flex-none cursor-pointer accent-[var(--red)]" @checked(old('health_ack'))
                        @change="delete errors.health_ack" @if ($errors->has('health_ack')) aria-invalid="true" @endif aria-describedby="health-ack-error">
                    <span>Ich trainiere eigenverantwortlich. Bei Vorerkrankungen, Gelenkbeschwerden oder Unsicherheit kläre ich vorher ärztlich ab, ob die Übungen für mich geeignet sind, und breche bei Schmerzen sofort ab.</span>
                </label>
                <p id="health-ack-error" class="m-0 text-[13px] font-semibold text-brand-ink" role="alert" x-show="errors.health_ack" x-cloak>Bitte bestätige den Gesundheitshinweis.</p>
                @error('health_ack')<p class="m-0 text-[13px] font-semibold text-brand-ink" role="alert" x-show="!errors.health_ack">{{ $message }}</p>@enderror
                <button type="button" class="btn-primary" @click="toStep3()">
                    Weiter
                    <x-glyph name="arrow" :size="22" :stroke="2.2" />
                </button>
                <button type="button" class="btn-ghost h-10 text-sm" @click="step = 1">← Zurück zu Schritt 1</button>
            </div>

            {{-- Schritt 3: Equipment (optional) --}}
            <div class="flex flex-col gap-[18px]" x-show="step === 3" @if ($startStep !== 3) x-cloak @endif>
                <div>
                    <h1 class="m-0 mb-2 text-[34px] font-extrabold leading-[1.1] tracking-[-0.025em]" tabindex="-1">Was hast du zu Hause?</h1>
                    <p class="m-0 text-[17px] text-muted">So planen wir nur Übungen, die du wirklich machen kannst. Später im Profil änderbar.</p>
                </div>
                <template x-for="slug in selected" :key="slug">
                    <input type="hidden" name="equipment[]" :value="slug">
                </template>
                <div class="grid grid-cols-[repeat(auto-fit,minmax(150px,1fr))] gap-3" role="group" aria-label="Vorhandenes Equipment">
                    @foreach ($equipment as $item)
                        <button type="button" @click="toggle('{{ $item->slug }}')" :aria-pressed="isOn('{{ $item->slug }}')"
                            class="relative flex min-h-32 cursor-pointer flex-col items-start justify-between gap-3 rounded-[20px] p-3.5 text-left text-ink"
                            :class="isOn('{{ $item->slug }}') ? 'border-[1.5px] border-jade bg-jade-soft' : 'border border-line bg-surface'">
                            <span class="flex size-12 items-center justify-center rounded-[15px]"
                                :class="isOn('{{ $item->slug }}') ? 'bg-surface text-jade-ink' : 'bg-raised text-muted'">
                                <x-glyph :d="$item->glyph" :size="26" />
                            </span>
                            <span class="text-[15px] font-bold leading-[1.25]">{{ $item->name }}</span>
                            <span x-show="isOn('{{ $item->slug }}')" x-cloak class="absolute right-2.5 top-2.5 flex size-6 items-center justify-center rounded-full bg-jade text-on-jade">
                                <x-glyph name="check" :size="15" :stroke="3.2" />
                            </span>
                        </button>
                    @endforeach
                </div>
                @error('equipment')<p class="m-0 text-[13px] font-semibold text-brand-ink" role="alert">{{ $message }}</p>@enderror
                <button type="submit" class="btn-primary">Konto erstellen &amp; starten</button>
                <button type="submit" name="skip_equipment" value="1" class="btn-ghost">Später auswählen</button>
                <button type="button" class="btn-ghost h-10 text-sm" @click="step = 2">← Zurück zu Schritt 2</button>
            </div>
        </form>
    </div>
</x-layouts.auth>
