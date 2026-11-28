<x-layouts.auth title="Neues Passwort">
    <form method="POST" action="{{ route('password.store') }}" class="flex flex-col gap-5" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div>
            <h1 class="m-0 mb-2 text-[34px] font-extrabold leading-[1.1] tracking-[-0.025em]">Neues Passwort setzen</h1>
            <p class="m-0 text-[17px] leading-normal text-muted">Wähle ein neues Passwort mit mindestens 8 Zeichen.</p>
        </div>
        <x-field label="E-Mail-Adresse" name="email" type="email" :value="$email" autocomplete="email" required />
        <x-field label="Neues Passwort" name="password" type="password" autocomplete="new-password" required hint="Mindestens 8 Zeichen" autofocus />
        <x-field label="Passwort bestätigen" name="password_confirmation" type="password" autocomplete="new-password" required />
        <button type="submit" class="btn-primary">Passwort speichern</button>
    </form>
</x-layouts.auth>
