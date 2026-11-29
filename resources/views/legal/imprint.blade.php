<x-layouts.page title="Impressum">
    <h2>Angaben zur Anbieterin / zum Anbieter</h2>
    <p>
        {{ $legal['name'] }}<br>
        @if (filled($legal['address']))
            {{ $legal['address'] }}<br>
        @endif
        {{ $legal['zip_city'] }}<br>
        {{ $legal['country'] }}
    </p>
    <p>KataFit ist ein privates, nicht kommerzielles Projekt.</p>

    <h2>Kontakt</h2>
    <p>E-Mail: <a href="mailto:{{ $legal['email'] }}">{{ $legal['email'] }}</a></p>

    <h2>Verantwortlich für den Inhalt</h2>
    <p>{{ $legal['name'] }}, Anschrift wie oben</p>

    <h2>Haftung für Inhalte</h2>
    <p>Die Trainingsinhalte von KataFit dienen der allgemeinen Fitness und ersetzen keine ärztliche oder physiotherapeutische Beratung. Bitte kläre bei Vorerkrankungen, Gelenkbeschwerden oder Unsicherheiten vor dem Training ab, ob die Übungen für dich geeignet sind. Brich eine Übung bei Schmerzen sofort ab.</p>
</x-layouts.page>
