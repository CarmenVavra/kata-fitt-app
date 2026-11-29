@php
    $toggles = [
        ['key' => 'sound_gong', 'name' => 'Gong bei Start & Ende', 'sub' => 'Klarer Ton pro Übung'],
        ['key' => 'sound_countdown', 'name' => 'Countdown-Töne', 'sub' => 'Piepton in den letzten 3 Sekunden'],
        ['key' => 'reminder_enabled', 'name' => 'Trainingserinnerung', 'sub' => '18:00 · nur an Trainingstagen'],
    ];
    $equipmentState = $equipment->mapWithKeys(fn ($e) => [$e->id => $e->is_active]);
    $devices = $equipment->map(fn ($e) => $e->only(['id', 'name', 'slug', 'description', 'is_active']))->values();
    $deviceErrors = $errors->getBag('device');
    $deviceOld = $deviceErrors->any() ? [
        'id' => old('device_id') ? (int) old('device_id') : null,
        'name' => old('name', ''), 'slug' => old('slug', ''), 'description' => old('description', ''),
        'is_active' => (bool) old('is_active', true),
    ] : null;
    $settings = $user->only(['sound_gong', 'sound_countdown', 'reminder_enabled', 'volume']);
@endphp
<x-layouts.app title="Profil & Geräte" subtitle="Einstellungen" active="profile" page-title="Profil">
    <div x-data="profileSettings({ equipment: @js($equipmentState), devices: @js($devices), systemSlugs: @js($systemSlugs), deviceOld: @js($deviceOld), settings: @js($settings), equipmentUrl: @js(url('/profil/geraete')), settingsUrl: @js(route('profile.settings')) })"
        class="mx-auto grid max-w-[1120px] grid-cols-[repeat(auto-fit,minmax(min(100%,340px),1fr))] items-start gap-5">

        <p x-show="error" x-cloak x-text="error" role="alert" class="col-span-full m-0 rounded-2xl bg-brand-soft px-4 py-3.5 text-[15px] font-semibold text-brand-ink"></p>

        <div class="flex flex-col gap-5">
            {{-- Profilkarte --}}
            <section class="card flex items-center gap-4 p-5" aria-label="Profil">
                <span class="flex size-16 flex-none items-center justify-center rounded-full bg-brand-soft text-[22px] font-extrabold text-brand-ink" aria-hidden="true">{{ $user->initials }}</span>
                <span class="flex min-w-0 flex-col gap-[3px]">
                    <span class="text-xl font-extrabold">{{ $user->full_name }}</span>
                    <span class="truncate text-sm text-muted">{{ $user->email }}</span>
                    <span class="text-[13px] font-bold text-gold-ink">{{ $belt['long'] }} · {{ $user->xp }} XP</span>
                </span>
            </section>

            {{-- Mein Equipment --}}
            <section class="card px-5 pb-3 pt-5" aria-labelledby="equip-title">
                <h2 id="equip-title" class="m-0 mb-0.5 text-xl font-extrabold">Mein Equipment</h2>
                <p class="m-0 mb-2 text-sm text-muted">Nur aktive Geräte kommen in deine Pläne.</p>
                <ul class="m-0 list-none p-0">
                    @foreach ($equipment as $item)
                        <li class="flex min-h-16 items-center gap-3 border-t border-line py-2">
                            <span class="flex size-11 flex-none items-center justify-center rounded-[14px] bg-raised text-brand-ink"><x-glyph :d="$item->glyph" /></span>
                            <span class="flex min-w-0 flex-1 flex-col gap-px">
                                <span class="text-base font-semibold" id="device-{{ $item->id }}">{{ $item->name }}</span>
                                @if ($item->description)
                                    <span class="truncate text-[13px] text-muted">{{ $item->description }}</span>
                                @endif
                            </span>
                            <button type="button" @click="openDevice({{ $item->id }})" aria-haspopup="dialog" aria-label="{{ $item->name }} bearbeiten"
                                class="flex size-11 flex-none cursor-pointer items-center justify-center rounded-full border-0 bg-raised text-ink hover:text-brand-ink">
                                <x-glyph name="sliders" :size="20" />
                            </button>
                            <button type="button" role="switch" :aria-checked="equipment[{{ $item->id }}] ? 'true' : 'false'" aria-labelledby="device-{{ $item->id }}"
                                @click="toggleEquipment({{ $item->id }})" class="flex h-11 flex-none cursor-pointer items-center border-0 bg-transparent p-0">
                                <x-switch on="equipment[{{ $item->id }}]" />
                            </button>
                        </li>
                    @endforeach
                    <li class="flex min-h-16 items-center gap-3 border-t border-line py-2">
                        <span class="flex size-11 flex-none items-center justify-center rounded-[14px] bg-raised text-brand-ink"><x-glyph name="person" /></span>
                        <span class="flex flex-1 flex-col gap-px">
                            <span class="text-base font-semibold">Ohne Gerät / Körpergewicht</span>
                            <span class="text-[13px] text-muted">Systembasis · immer verfügbar</span>
                        </span>
                        <span class="inline-flex h-7 flex-none items-center rounded-full bg-jade-soft px-3 text-[13px] font-bold text-jade-ink">Immer dabei</span>
                    </li>
                </ul>
                <button type="button" @click="openDevice(null)" aria-haspopup="dialog" class="btn-outline mb-2 mt-2 h-[52px] w-full text-base">
                    <x-glyph name="plus" :size="20" :stroke="2.4" />Gerät hinzufügen
                </button>
            </section>

            {{-- Gerät anlegen / bearbeiten --}}
            <x-sheet show="device !== null" close="closeDevice()" labelledby="device-title" z="z-[55]">
                <template x-if="device">
                    <div class="flex flex-col gap-5">
                        <div class="flex items-center justify-between gap-3">
                            <h2 id="device-title" class="m-0 text-2xl font-extrabold tracking-[-0.02em]" x-text="confirmDelete ? 'Gerät löschen?' : (device.id ? 'Gerät bearbeiten' : 'Neues Gerät')"></h2>
                            <button type="button" @click="closeDevice()" aria-label="Schließen" class="flex size-12 flex-none cursor-pointer items-center justify-center rounded-full border-0 bg-raised text-ink">
                                <x-glyph name="x" :size="22" :stroke="2.2" />
                            </button>
                        </div>

                        {{-- Löschbestätigung (eigener Dialog statt window.confirm) --}}
                        <form x-show="confirmDelete" method="POST" :action="deviceUrl(device)" class="flex flex-col gap-4">
                            @csrf
                            @method('DELETE')
                            <p class="m-0 text-base leading-[1.5] text-muted">
                                <span x-text="device.name" class="font-bold text-ink"></span> wird gelöscht. Eigene Übungen, die dieses Gerät brauchen, werden archiviert. Standard-Übungen und deine Trainingshistorie bleiben erhalten.
                            </p>
                            <button type="submit" class="btn-primary">Ja, Gerät löschen</button>
                            <button type="button" class="btn-ghost" @click="confirmDelete = false">Abbrechen</button>
                        </form>

                        <form x-show="!confirmDelete" method="POST" :action="deviceUrl(device)" class="flex flex-col gap-4" novalidate>
                            @csrf
                            <input type="hidden" name="_method" :value="device.id ? 'PUT' : 'POST'">
                            <input type="hidden" name="device_id" :value="device.id ?? ''">
                            <div class="flex flex-col gap-2">
                                <label for="device-name" class="field-label">Name</label>
                                <input id="device-name" name="name" type="text" x-model="device.name" required maxlength="60" class="field-input"
                                    @if ($deviceErrors->has('name')) aria-invalid="true" aria-describedby="device-name-error" @endif>
                                @if ($deviceErrors->has('name'))<p id="device-name-error" class="field-error" role="alert">{{ $deviceErrors->first('name') }}</p>@endif
                            </div>
                            <div class="flex flex-col gap-2">
                                <label for="device-slug" class="field-label">Kurzname (Slug)</label>
                                <input id="device-slug" name="slug" type="text" x-model="device.slug" maxlength="60" class="field-input font-mono"
                                    :readonly="isSystem(device)" :placeholder="slugify(device.name)" aria-describedby="device-slug-hint"
                                    @if ($deviceErrors->has('slug')) aria-invalid="true" @endif>
                                <span id="device-slug-hint" class="text-[13px] text-muted" x-text="isSystem(device) ? 'Standard-Gerät: Der Kurzname bleibt fest, damit alle passenden Übungen verknüpft bleiben.' : 'Optional – wird sonst aus dem Namen erzeugt.'"></span>
                                @if ($deviceErrors->has('slug'))<p class="field-error" role="alert">{{ $deviceErrors->first('slug') }}</p>@endif
                            </div>
                            <div class="flex flex-col gap-2">
                                <label for="device-description" class="field-label">Hinweis zur Nutzung (50+)</label>
                                <textarea id="device-description" name="description" x-model="device.description" maxlength="500" rows="3" class="field-input"
                                    placeholder="z. B. Niedrige Stufe wählen, Knie leicht gebeugt"></textarea>
                                @if ($deviceErrors->has('description'))<p class="field-error" role="alert">{{ $deviceErrors->first('description') }}</p>@endif
                            </div>
                            <input type="hidden" name="is_active" :value="device.is_active ? 1 : 0">
                            <button type="button" role="switch" :aria-checked="device.is_active ? 'true' : 'false'" @click="device.is_active = !device.is_active"
                                class="flex min-h-14 w-full cursor-pointer items-center gap-3.5 rounded-[18px] border border-line bg-surface px-4 text-left text-ink">
                                <span class="flex-1 text-base font-semibold">Aktiv – in Pläne aufnehmen</span>
                                <x-switch on="device.is_active" />
                            </button>
                            <button type="submit" class="btn-primary" x-text="device.id ? 'Speichern' : 'Gerät hinzufügen'"></button>
                        </form>

                        <template x-if="device.id && !confirmDelete">
                            <div class="flex flex-col gap-2 border-t border-line pt-4">
                                <form method="POST" :action="deviceUrl(device) + '/uebungen'">
                                    @csrf
                                    <input type="hidden" name="count" value="5">
                                    <button type="submit" class="btn-outline h-[52px] w-full text-base">
                                        <x-glyph name="plus" :size="20" :stroke="2.4" />5 neue Übungen generieren
                                    </button>
                                </form>
                                <p class="m-0 text-center text-[13px] text-muted">Übungen, die es schon gibt, werden übersprungen.</p>
                                <button type="button" @click="confirmDelete = true" class="btn-ghost text-brand-ink">
                                    <span class="inline-flex items-center gap-2"><x-glyph name="trash" :size="20" />Gerät löschen</span>
                                </button>
                            </div>
                        </template>
                    </div>
                </template>
            </x-sheet>

            {{-- Training: Stufe, sanfter Modus, Beschwerden --}}
            <section class="card flex flex-col gap-4 p-5" aria-labelledby="training-title">
                <div>
                    <h2 id="training-title" class="m-0 mb-0.5 text-xl font-extrabold">Mein Training</h2>
                    <p class="m-0 text-sm text-muted">Freigeschaltet: Übungen bis Schwierigkeit {{ $maxDifficulty }}/5{{ $user->gentle_mode ? ' (sanfter Modus)' : '' }}.</p>
                </div>
                <form method="POST" action="{{ route('profile.training') }}" class="flex flex-col gap-5" novalidate>
                    @csrf
                    @method('PUT')
                    <x-fitness-fields :level="old('fitness_level', $user->fitness_level)" :gentle="(bool) old('gentle_mode', $user->gentle_mode)"
                        :joints="(array) old('joint_limits', $user->jointLimits())" bag="training" prefix="profile-fit" />
                    <button type="submit" class="btn-outline h-[52px] text-base">Training speichern</button>
                </form>
            </section>

            {{-- Konto --}}
            <section class="card flex flex-col gap-4 p-5" aria-labelledby="account-title">
                <h2 id="account-title" class="m-0 text-xl font-extrabold">Konto</h2>
                <form method="POST" action="{{ route('profile.account') }}" class="flex flex-col gap-4" novalidate>
                    @csrf
                    @method('PUT')
                    <div class="grid grid-cols-[repeat(auto-fit,minmax(150px,1fr))] gap-3.5">
                        <x-field label="Vorname" name="first_name" :value="$user->first_name" bag="account" autocomplete="given-name" required />
                        <x-field label="Name" name="last_name" :value="$user->last_name" bag="account" autocomplete="family-name" required />
                    </div>
                    <x-field label="E-Mail-Adresse" name="email" type="email" :value="$user->email" bag="account" autocomplete="email" required />
                    <button type="submit" class="btn-outline h-[52px] text-base">Kontodaten speichern</button>
                </form>
            </section>

            {{-- Passwort ändern --}}
            <section class="card flex flex-col gap-4 p-5" aria-labelledby="pw-title">
                <h2 id="pw-title" class="m-0 text-xl font-extrabold">Passwort ändern</h2>
                <form method="POST" action="{{ route('profile.password') }}" class="flex flex-col gap-4" novalidate>
                    @csrf
                    @method('PUT')
                    <x-field label="Aktuelles Passwort" name="current_password" type="password" bag="password" autocomplete="current-password" required />
                    <x-field label="Neues Passwort" name="password" type="password" bag="password" autocomplete="new-password" hint="Mindestens 8 Zeichen" required />
                    <x-field label="Neues Passwort bestätigen" name="password_confirmation" type="password" bag="password" autocomplete="new-password" required />
                    <button type="submit" class="btn-outline h-[52px] text-base"><x-glyph name="key" :size="20" />Passwort ändern</button>
                </form>
            </section>
        </div>

        <div class="flex flex-col gap-5">
            {{-- Darstellung --}}
            <section class="card flex flex-col gap-3.5 p-5" aria-labelledby="look-title" x-data="themeSwitch">
                <h2 id="look-title" class="m-0 text-xl font-extrabold">Darstellung</h2>
                <div class="grid grid-cols-2 gap-1.5 rounded-[18px] bg-raised p-[5px]" role="group" aria-label="Farbschema">
                    <button type="button" @click="set('dark')" :aria-pressed="theme === 'dark'"
                        class="flex h-[52px] cursor-pointer items-center justify-center gap-2.5 rounded-[14px] border-0 text-base font-bold"
                        :class="theme === 'dark' ? 'bg-surface text-ink shadow-seg' : 'bg-transparent text-muted'">
                        <x-glyph name="moon" :size="22" />Dark Mode
                    </button>
                    <button type="button" @click="set('light')" :aria-pressed="theme === 'light'"
                        class="flex h-[52px] cursor-pointer items-center justify-center gap-2.5 rounded-[14px] border-0 text-base font-bold"
                        :class="theme === 'light' ? 'bg-surface text-ink shadow-seg' : 'bg-transparent text-muted'">
                        <x-glyph name="sun" :size="22" />Light Mode
                    </button>
                </div>
            </section>

            {{-- Sound & Erinnerungen --}}
            <section class="card px-5 pb-3 pt-5" aria-labelledby="sound-title">
                <h2 id="sound-title" class="m-0 mb-1.5 text-xl font-extrabold">Sound &amp; Erinnerungen</h2>
                @foreach ($toggles as $t)
                    <button type="button" role="switch" :aria-checked="settings.{{ $t['key'] }} ? 'true' : 'false'" @click="toggleSetting('{{ $t['key'] }}')"
                        class="flex min-h-[68px] w-full cursor-pointer items-center gap-3.5 border-0 border-t border-line bg-transparent px-0 py-2 text-left text-ink">
                        <span class="flex flex-1 flex-col gap-px">
                            <span class="text-base font-semibold">{{ $t['name'] }}</span>
                            <span class="text-[13px] text-muted">{{ $t['sub'] }}</span>
                        </span>
                        <x-switch on="settings.{{ $t['key'] }}" />
                    </button>
                @endforeach
                <div class="flex flex-col gap-2.5 border-t border-line py-3.5">
                    <span class="text-base font-semibold" id="volume-label">Lautstärke</span>
                    <div class="grid grid-cols-3 gap-1.5 rounded-2xl bg-raised p-[5px]" role="group" aria-labelledby="volume-label">
                        @foreach (['Leise', 'Mittel', 'Laut'] as $i => $label)
                            <button type="button" @click="save('volume', {{ $i + 1 }})" :aria-pressed="settings.volume === {{ $i + 1 }}"
                                class="flex h-12 cursor-pointer items-center justify-center rounded-[14px] border-0 text-[15px] font-bold"
                                :class="settings.volume === {{ $i + 1 }} ? 'bg-surface text-ink shadow-seg' : 'bg-transparent text-muted'">{{ $label }}</button>
                        @endforeach
                    </div>
                </div>
            </section>

            @can('admin')
                {{-- Verwaltung (nur Admins) --}}
                <a href="{{ route('admin.index') }}" class="card flex min-h-[76px] items-center gap-3.5 p-5 text-ink hover:bg-raised hover:text-ink hover:no-underline">
                    <span class="flex size-11 flex-none items-center justify-center rounded-[14px] bg-brand-soft text-brand-ink"><x-glyph name="shield" /></span>
                    <span class="flex flex-1 flex-col gap-px">
                        <span class="text-lg font-extrabold">Verwaltung</span>
                        <span class="text-[13px] text-muted">Einladungen &amp; Nutzer:innen</span>
                    </span>
                    <x-glyph name="arrow" :size="20" class="text-muted" />
                </a>
            @endcan

            {{-- Rechtliches --}}
            <section class="card flex flex-col p-5" aria-labelledby="legal-title">
                <h2 id="legal-title" class="m-0 mb-2 text-xl font-extrabold">Rechtliches</h2>
                <a href="{{ route('legal.imprint') }}" class="flex min-h-14 items-center justify-between border-t border-line font-semibold text-ink">Impressum <x-glyph name="arrow" :size="20" class="text-muted" /></a>
                <a href="{{ route('legal.privacy') }}" class="flex min-h-14 items-center justify-between border-t border-line font-semibold text-ink">Datenschutzerklärung <x-glyph name="arrow" :size="20" class="text-muted" /></a>
            </section>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="flex h-[58px] w-full cursor-pointer items-center justify-center gap-2.5 rounded-[18px] border border-line bg-surface text-[17px] font-bold text-brand-ink hover:bg-brand-soft">
                    <x-glyph name="out" :size="22" />Abmelden
                </button>
            </form>

            <x-confirm-dialog :action="route('profile.destroy')" method="DELETE" title="Konto wirklich löschen?" confirm="Konto endgültig löschen" :open="$errors->deletion->any()"
                trigger-class="btn-ghost text-sm">
                <x-slot:trigger>Konto löschen</x-slot:trigger>
                Dein Konto, alle Einheiten, XP und Einstellungen werden dauerhaft gelöscht. Das kann nicht rückgängig gemacht werden.
                <x-slot:fields>
                    <x-field label="Zur Bestätigung: dein Passwort" name="password" type="password" bag="deletion" autocomplete="current-password" required class="text-left text-ink" />
                </x-slot:fields>
            </x-confirm-dialog>
        </div>
    </div>
</x-layouts.app>
