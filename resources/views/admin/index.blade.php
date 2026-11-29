@php
    use App\Enums\InvitationStatus;
    use App\Enums\UserRole;

    $invitationErrors = $errors->getBag('invitation');
    $userErrors = $errors->getBag('users');
    $pill = 'inline-flex h-7 flex-none items-center rounded-full px-3 text-[13px] font-bold';
    $shareText = fn ($inv) => 'Hallo! Hier ist deine Einladung zu KataFit: '.$inv->registerUrl()
        .' – Einladungscode: '.$inv->code.' (gültig bis '.$inv->expires_at->format('d.m.Y').')';
@endphp
<x-layouts.app title="Verwaltung" subtitle="Nur für Admins" active="admin" page-title="Verwaltung">
    <div x-data="adminPanel" class="mx-auto grid max-w-[1120px] grid-cols-[repeat(auto-fit,minmax(min(100%,400px),1fr))] items-start gap-5">

        <p class="sr-only" aria-live="polite" x-text="announce"></p>

        <div class="flex flex-col gap-5">
            {{-- Neue Einladung --}}
            <section class="card flex flex-col gap-4 p-5" aria-labelledby="invite-title">
                <div>
                    <h2 id="invite-title" class="m-0 mb-0.5 text-xl font-extrabold">Neue Einladung</h2>
                    <p class="m-0 text-sm text-muted">Ein Code gilt für genau eine Person. Du brauchst ihre E-Mail-Adresse nicht.</p>
                </div>
                <form method="POST" action="{{ route('admin.invitations.store') }}" class="flex flex-col gap-4" novalidate>
                    @csrf
                    <fieldset class="m-0 flex flex-col gap-2 border-0 p-0">
                        <legend class="field-label mb-2 p-0">Rolle</legend>
                        <div class="grid grid-cols-2 gap-1.5 rounded-[18px] bg-raised p-[5px]">
                            @foreach (UserRole::cases() as $role)
                                <label class="relative flex h-12 cursor-pointer items-center justify-center rounded-[14px] text-base font-bold text-muted has-[:checked]:bg-surface has-[:checked]:text-ink has-[:checked]:shadow-seg has-[:focus-visible]:outline has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-brand">
                                    <input type="radio" name="role" value="{{ $role->value }}" class="sr-only" @checked(old('role', UserRole::User->value) === $role->value)>
                                    {{ $role->label() }}
                                </label>
                            @endforeach
                        </div>
                        @if ($invitationErrors->has('role'))<p class="field-error" role="alert">{{ $invitationErrors->first('role') }}</p>@endif
                    </fieldset>

                    <x-field label="Für wen? (nur für dich sichtbar)" name="note" bag="invitation" maxlength="120" placeholder="z. B. Anna vom Dojo" autocomplete="off" />

                    <fieldset class="m-0 flex flex-col gap-2 border-0 p-0">
                        <legend class="field-label mb-2 p-0">Gültig für</legend>
                        <div class="grid grid-cols-3 gap-1.5 rounded-[18px] bg-raised p-[5px]">
                            @foreach ($dayOptions as $days)
                                <label class="relative flex h-12 cursor-pointer items-center justify-center rounded-[14px] text-[15px] font-bold text-muted has-[:checked]:bg-surface has-[:checked]:text-ink has-[:checked]:shadow-seg has-[:focus-visible]:outline has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-brand">
                                    <input type="radio" name="days" value="{{ $days }}" class="sr-only" @checked((int) old('days', 14) === $days)>
                                    {{ $days }} Tage
                                </label>
                            @endforeach
                        </div>
                        @if ($invitationErrors->has('days'))<p class="field-error" role="alert">{{ $invitationErrors->first('days') }}</p>@endif
                    </fieldset>

                    <button type="submit" class="btn-primary"><x-glyph name="plus" :size="22" :stroke="2.4" />Einladung erstellen</button>
                </form>
            </section>

            {{-- Einladungen --}}
            <section class="card px-5 pb-3 pt-5" aria-labelledby="invites-title">
                <h2 id="invites-title" class="m-0 mb-2 text-xl font-extrabold">Einladungen</h2>
                @if ($invitations->isEmpty())
                    <p class="m-0 border-t border-line py-4 text-[15px] text-muted">Noch keine Einladungen erstellt.</p>
                @endif
                <ul class="m-0 list-none p-0">
                    @foreach ($invitations as $inv)
                        @php($status = $inv->status())
                        <li @class(['flex flex-col gap-3 border-t border-line py-4', 'rounded-2xl bg-jade-soft/40 px-3 -mx-3' => $newId === $inv->id])>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="mr-auto select-all font-mono text-lg font-bold tracking-[0.06em]" id="inv-{{ $inv->id }}">{{ $inv->code }}</span>
                                <span class="{{ $pill }} {{ $status->toneClasses() }}">{{ $status->label() }}</span>
                                <span class="{{ $pill }} {{ $inv->role === UserRole::Admin ? 'bg-brand-soft text-brand-ink' : 'bg-raised text-muted' }}">{{ $inv->role->label() }}</span>
                            </div>
                            <div class="flex flex-col gap-0.5 text-sm text-muted">
                                @if ($inv->note)<span class="font-semibold text-ink">{{ $inv->note }}</span>@endif
                                @if ($status === InvitationStatus::Used)
                                    <span>Eingelöst {{ $inv->used_at?->format('d.m.Y') }}{{ $inv->redeemer ? ' von '.$inv->redeemer->full_name : '' }}</span>
                                @elseif ($status === InvitationStatus::Revoked)
                                    <span>Widerrufen am {{ $inv->revoked_at?->format('d.m.Y') }}</span>
                                @else
                                    <span>{{ $status === InvitationStatus::Expired ? 'Abgelaufen am' : 'Gültig bis' }} {{ $inv->expires_at->format('d.m.Y, H:i') }} Uhr</span>
                                @endif
                            </div>

                            <div class="flex flex-wrap gap-2">
                                @if ($status === InvitationStatus::Open)
                                    <button type="button" class="chip" @click="share(@js($shareText($inv)), 'share-{{ $inv->id }}')" aria-describedby="inv-{{ $inv->id }}">
                                        <x-glyph name="arrow" :size="18" />
                                        <span x-text="copied === 'share-{{ $inv->id }}' ? 'Nachricht kopiert' : 'Teilen'">Teilen</span>
                                    </button>
                                    <button type="button" class="chip" @click="copy(@js($inv->registerUrl()), 'link-{{ $inv->id }}')" aria-describedby="inv-{{ $inv->id }}">
                                        <x-glyph name="check" :size="18" x-show="copied === 'link-{{ $inv->id }}'" x-cloak />
                                        <span x-text="copied === 'link-{{ $inv->id }}' ? 'Kopiert' : 'Link kopieren'">Link kopieren</span>
                                    </button>
                                    <button type="button" class="chip" @click="copy(@js($inv->code), 'code-{{ $inv->id }}')" aria-describedby="inv-{{ $inv->id }}">
                                        <span x-text="copied === 'code-{{ $inv->id }}' ? 'Kopiert' : 'Code kopieren'">Code kopieren</span>
                                    </button>
                                    <x-confirm-dialog :action="route('admin.invitations.revoke', $inv)" method="PATCH" title="Einladung widerrufen?" confirm="Ja, widerrufen"
                                        trigger-class="chip text-brand-ink" :trigger-label="'Einladung '.$inv->code.' widerrufen'">
                                        <x-slot:trigger>Widerrufen</x-slot:trigger>
                                        Mit dem Code {{ $inv->code }} kann sich danach niemand mehr registrieren.
                                    </x-confirm-dialog>
                                @else
                                    <x-confirm-dialog :action="route('admin.invitations.destroy', $inv)" method="DELETE" title="Einladung entfernen?" confirm="Ja, entfernen"
                                        trigger-class="chip" :trigger-label="'Einladung '.$inv->code.' aus der Liste entfernen'">
                                        <x-slot:trigger><x-glyph name="trash" :size="18" />Entfernen</x-slot:trigger>
                                        Der Eintrag {{ $inv->code }} verschwindet aus der Liste. Konten, die damit erstellt wurden, bleiben bestehen.
                                    </x-confirm-dialog>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>

        {{-- Nutzer:innen --}}
        <section class="card px-5 pb-3 pt-5" aria-labelledby="users-title">
            <h2 id="users-title" class="m-0 mb-0.5 text-xl font-extrabold">Nutzer:innen</h2>
            <p class="m-0 mb-2 text-sm text-muted">{{ $users->count() }} {{ $users->count() === 1 ? 'Konto' : 'Konten' }} · Admins können Einladungen erstellen und Konten verwalten.</p>
            @if ($userErrors->any())
                <p class="m-0 mb-3 rounded-2xl bg-brand-soft px-4 py-3.5 text-[15px] font-semibold text-brand-ink" role="alert">{{ $userErrors->first() }}</p>
            @endif
            <ul class="m-0 list-none p-0">
                @foreach ($users as $u)
                    @php($isMe = $u->is($me))
                    @php($targetRole = $u->isAdmin() ? UserRole::User : UserRole::Admin)
                    <li class="flex flex-col gap-3 border-t border-line py-4">
                        <div class="flex items-center gap-3">
                            <span class="flex size-11 flex-none items-center justify-center rounded-full bg-brand-soft font-extrabold text-brand-ink" aria-hidden="true">{{ $u->initials }}</span>
                            <span class="flex min-w-0 flex-1 flex-col gap-px">
                                <span class="font-bold" id="user-{{ $u->id }}">{{ $u->full_name }}@if ($isMe) <span class="font-semibold text-muted">(du)</span>@endif</span>
                                <span class="truncate text-[13px] text-muted">{{ $u->email }}</span>
                                <span class="text-[13px] text-muted">Dabei seit {{ $u->created_at?->format('d.m.Y') }}@if ($u->invitation?->note) · {{ $u->invitation->note }}@endif</span>
                            </span>
                            <span class="{{ $pill }} {{ $u->isAdmin() ? 'bg-brand-soft text-brand-ink' : 'bg-raised text-muted' }}">{{ $u->role->label() }}</span>
                        </div>
                        @unless ($isMe)
                            <div class="flex flex-wrap gap-2">
                                <x-confirm-dialog :action="route('admin.users.role', $u)" method="PATCH"
                                    :title="$targetRole === UserRole::Admin ? 'Zur Admin machen?' : 'Admin-Rechte entziehen?'"
                                    :confirm="$targetRole === UserRole::Admin ? 'Ja, Admin-Rechte geben' : 'Ja, Rechte entziehen'"
                                    trigger-class="chip" :trigger-label="($targetRole === UserRole::Admin ? 'Zur Admin machen: ' : 'Admin-Rechte entziehen: ').$u->full_name">
                                    <x-slot:trigger><x-glyph name="shield" :size="18" />{{ $targetRole === UserRole::Admin ? 'Zur Admin machen' : 'Admin-Rechte entziehen' }}</x-slot:trigger>
                                    @if ($targetRole === UserRole::Admin)
                                        {{ $u->full_name }} kann dann Einladungen erstellen und alle Konten verwalten.
                                    @else
                                        {{ $u->full_name }} wird wieder normale Nutzer:in.
                                    @endif
                                    <x-slot:fields><input type="hidden" name="role" value="{{ $targetRole->value }}"></x-slot:fields>
                                </x-confirm-dialog>
                                <x-confirm-dialog :action="route('admin.users.destroy', $u)" method="DELETE" title="Konto löschen?" confirm="Konto endgültig löschen"
                                    trigger-class="chip text-brand-ink" :trigger-label="'Konto von '.$u->full_name.' löschen'">
                                    <x-slot:trigger><x-glyph name="trash" :size="18" />Löschen</x-slot:trigger>
                                    Das Konto von {{ $u->full_name }} mit allen Einheiten, Geräten und eigenen Übungen wird dauerhaft gelöscht. Das kann nicht rückgängig gemacht werden.
                                </x-confirm-dialog>
                            </div>
                        @endunless
                    </li>
                @endforeach
            </ul>
        </section>
    </div>
</x-layouts.app>
