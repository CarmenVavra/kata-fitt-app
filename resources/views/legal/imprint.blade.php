<x-layouts.page title="Impressum">
    <h2>Angaben gemäß § 5 DDG</h2>
    <p>
        {{ $legal['company'] }}<br>
        {{ $legal['owner'] }}<br>
        {{ $legal['street'] }}<br>
        {{ $legal['zip_city'] }}<br>
        {{ $legal['country'] }}
    </p>

    <h2>Kontakt</h2>
    <p>
        Telefon: {{ $legal['phone'] }}<br>
        E-Mail: <a href="mailto:{{ $legal['email'] }}">{{ $legal['email'] }}</a>
    </p>

    @if (filled($legal['vat_id']))
        <h2>Umsatzsteuer-ID</h2>
        <p>Umsatzsteuer-Identifikationsnummer gemäß § 27 a UStG: {{ $legal['vat_id'] }}</p>
    @endif

    <h2>Verantwortlich für den Inhalt</h2>
    <p>{{ $legal['responsible_content'] }}</p>

    <h2>Haftung für Inhalte</h2>
    <p>Die Trainingsinhalte von KataFit dienen der allgemeinen Fitness und ersetzen keine ärztliche oder physiotherapeutische Beratung. Bitte kläre bei Vorerkrankungen, Gelenkbeschwerden oder Unsicherheiten vor dem Training ab, ob die Übungen für dich geeignet sind. Brich eine Übung bei Schmerzen sofort ab.</p>

    <h2>Verbraucherstreitbeilegung</h2>
    <p>Wir sind nicht bereit oder verpflichtet, an Streitbeilegungsverfahren vor einer Verbraucherschlichtungsstelle teilzunehmen.</p>
</x-layouts.page>
