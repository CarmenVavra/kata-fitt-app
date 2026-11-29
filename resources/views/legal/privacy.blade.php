<x-layouts.page title="Datenschutzerklärung">
    <h2>1. Verantwortliche Person</h2>
    <p>
        {{ $legal['name'] }}<br>
        @if (filled($legal['address']))
            {{ $legal['address'] }}<br>
        @endif
        {{ $legal['zip_city'] }}, {{ $legal['country'] }}<br>
        E-Mail: <a href="mailto:{{ $legal['email'] }}">{{ $legal['email'] }}</a>
    </p>
    <p>KataFit wird als privates, nicht kommerzielles Projekt betrieben.</p>

    <h2>2. Welche Daten verarbeitet werden</h2>
    <ul>
        <li><strong>Kontodaten:</strong> Vorname, Name, E-Mail-Adresse und ein verschlüsselt (gehasht) gespeichertes Passwort.</li>
        <li><strong>Trainingsdaten:</strong> vorhandenes Equipment, absolvierte Einheiten, Dauer, Dojo-XP, Serie sowie deine freiwilligen Angaben zu Gelenken und Energie (Skala 1–5).</li>
        <li><strong>Einstellungen:</strong> Darstellung (Dark/Light), Sound- und Erinnerungseinstellungen.</li>
        <li><strong>Technische Daten:</strong> IP-Adresse und Browserkennung in der Sitzung sowie in Server-Logdateien des Hosters.</li>
    </ul>
    <p>Angaben zu Gelenken und Energie können Rückschlüsse auf deinen Gesundheitszustand zulassen. Sie sind freiwillig, werden ausschließlich zur Anpassung deiner nächsten Einheit genutzt und nicht an Dritte weitergegeben (Art. 9 Abs. 2 lit. a DSGVO – Einwilligung durch freiwillige Angabe).</p>

    <h2>3. Zweck und Rechtsgrundlage</h2>
    <p>Ich verarbeite deine Daten, um dir das Konto und die Trainingsfunktionen bereitzustellen (Art. 6 Abs. 1 lit. b DSGVO) sowie zur Sicherheit des Betriebs, z. B. Schutz vor Missbrauch beim Login (Art. 6 Abs. 1 lit. f DSGVO).</p>

    <h2>4. Cookies & lokaler Speicher</h2>
    <p>KataFit setzt nur technisch notwendige Cookies (Sitzung, CSRF-Schutz, optional „Angemeldet bleiben“). Deine Theme-Wahl und der Stand eines laufenden Trainings werden lokal in deinem Browser (localStorage / sessionStorage) gespeichert. Es gibt kein Tracking und keine Werbung.</p>

    <h2>5. Schriftarten & externe Dienste</h2>
    <p>Alle Schriftarten werden lokal vom eigenen Server geladen. Es werden keine Daten an Google Fonts, Analyse- oder Werbedienste übertragen.</p>

    <h2>6. Hosting</h2>
    <p>Die App wird gehostet bei: {{ $legal['hoster'] }}. Mit dem Hoster besteht ein Vertrag zur Auftragsverarbeitung (Art. 28 DSGVO).</p>

    <h2>7. Speicherdauer</h2>
    <p>Deine Daten werden gespeichert, solange dein Konto besteht. Wenn du dein Konto im Profil löschst, werden Konto und alle Trainingsdaten sofort entfernt.</p>

    <h2>8. Deine Rechte</h2>
    <p>Du hast das Recht auf Auskunft, Berichtigung, Löschung, Einschränkung der Verarbeitung, Datenübertragbarkeit und Widerspruch (Art. 15–21 DSGVO) sowie das Recht, eine Einwilligung jederzeit zu widerrufen. Außerdem kannst du dich bei einer Datenschutz-Aufsichtsbehörde beschweren.</p>

    <p class="text-sm text-muted">Stand: {{ now()->translatedFormat('F Y') }}</p>
</x-layouts.page>
