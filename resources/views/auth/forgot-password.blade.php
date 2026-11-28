<x-layouts.auth title="Passwort vergessen">
    <div class="flex flex-col gap-5">
        <a href="{{ route('login') }}" class="inline-flex min-h-12 items-center gap-1.5 self-start text-[15px] font-bold text-muted">
            <x-glyph name="back" :size="20" :stroke="2.2" />
            Zurück zum Login
        </a>

        @if ($sentTo)
            <div class="flex flex-col gap-5">
                <div class="flex size-[72px] items-center justify-center rounded-full bg-jade-soft text-jade-ink" aria-hidden="true">
                    <x-glyph name="check" :size="36" :stroke="2.4" />
                </div>
                <div>
                    <h1 class="m-0 mb-2 text-[34px] font-extrabold leading-[1.1] tracking-[-0.025em]">Link wurde gesendet</h1>
                    <p class="m-0 text-[17px] leading-normal text-muted" role="status">
                        Bitte prüfe dein Postfach: <strong class="text-ink">{{ $sentTo }}</strong>. Der Link ist {{ $expires }} Minuten gültig.
                    </p>
                </div>
                <a href="{{ route('login') }}" class="btn-primary text-white hover:text-white hover:no-underline">Zurück zum Login</a>
                <form method="POST" action="{{ route('password.email') }}">
                    @csrf
                    <input type="hidden" name="email" value="{{ $sentTo }}">
                    <button type="submit" class="btn-ghost">Keine E-Mail erhalten? Erneut senden</button>
                </form>
            </div>
        @else
            <form method="POST" action="{{ route('password.email') }}" class="flex flex-col gap-5" novalidate>
                @csrf
                <div>
                    <h1 class="m-0 mb-2 text-[34px] font-extrabold leading-[1.1] tracking-[-0.025em]">Passwort vergessen?</h1>
                    <p class="m-0 text-[17px] leading-normal text-muted">Kein Problem. Wir schicken dir einen Link, mit dem du ein neues Passwort setzt.</p>
                </div>
                <x-field label="E-Mail-Adresse" name="email" type="email" autocomplete="email" inputmode="email" required autofocus />
                <button type="submit" class="btn-primary">Reset-Link senden</button>
            </form>
        @endif
    </div>
</x-layouts.auth>
