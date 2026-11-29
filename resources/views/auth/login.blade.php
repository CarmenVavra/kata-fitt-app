<x-layouts.auth title="Anmelden">
    <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-5" x-data="{ remember: {{ old('remember', true) ? 'true' : 'false' }} }" novalidate>
        @csrf
        <div>
            <h1 class="m-0 mb-2 text-[34px] font-extrabold leading-[1.1] tracking-[-0.025em]">Willkommen zurück</h1>
            <p class="m-0 text-[17px] text-muted">Schön, dich zu sehen. Dein Training wartet.</p>
        </div>

        <x-field label="E-Mail-Adresse" name="email" type="email" autocomplete="email" inputmode="email" required autofocus />
        <x-field label="Passwort" name="password" type="password" autocomplete="current-password" required />

        <div class="flex flex-wrap items-center justify-between gap-3">
            <label class="flex min-h-12 cursor-pointer items-center gap-3 text-[15px] font-medium">
                <input type="checkbox" name="remember" value="1" class="peer sr-only" x-model="remember">
                <span class="flex size-7 flex-none items-center justify-center rounded-lg border-[1.5px] border-muted bg-surface peer-checked:border-brand peer-checked:bg-brand peer-focus-visible:outline-3 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand-hi" aria-hidden="true">
                    <x-glyph name="check" :size="18" :stroke="3" class="text-white" x-show="remember" x-cloak />
                </span>
                Angemeldet bleiben
            </label>
            <a href="{{ route('password.request') }}" class="inline-flex min-h-12 items-center text-[15px] font-bold">Passwort vergessen?</a>
        </div>

        <button type="submit" class="btn-primary">
            <x-glyph name="arrow" :size="22" :stroke="2.2" />
            Bei KataFit anmelden
        </button>
        <p class="m-0 text-center text-base text-muted">Einladungscode erhalten? <a href="{{ route('register') }}" class="font-bold">Jetzt registrieren</a></p>
    </form>
</x-layouts.auth>
