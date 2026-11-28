# Handoff: KataFit (Fitness-, Karate- & Home-Gym-PWA)

## Overview
KataFit hilft einer 50-jährigen Nutzerin, ohne Entscheidungsmüdigkeit alle 1–2 Tage zu trainieren. Die App kombiniert Karate-Grundtechniken & Boxsack, Kraft, Cardio und Dehnen in einer festen 3-Tage-Rotation (A/B/C). Jeden Tag gibt es genau einen Vorschlag und einen großen Button.

Umfang: Auth (Login, Registrierung inkl. Equipment-Onboarding, Passwort vergessen), Dashboard „Heute", Workout-Player, Workout-Abschluss mit Gelenk-/Energie-Check, Übungs-Bibliothek („Dojo") mit Detailansicht, Fortschritt & Gürtel-Pfad, Profil & Geräteverwaltung. Alles in **Dark Mode (Standard)** und **Light Mode**, **Mobile-First** (390 px) mit Tablet- und Desktop-Layout. UI-Sprache: **Deutsch**.

## About the Design Files
Die Dateien in `design_reference/` sind **Design-Referenzen in HTML** (Prototypen für Look und Verhalten), **kein Produktionscode**. Aufgabe: die Designs in der Ziel-Codebase mit deren Frameworks und Mustern nachbauen. Gibt es noch keine Codebase, ein passendes Framework wählen. Empfehlung: React/Vue/Svelte mit Vite plus `vite-plugin-pwa`, TypeScript.

- `design_reference/KataFit.dc.html`: der komplette, responsive, klickbare Prototyp. Theme-Toggle, Navigation, Timer, Filter, Equipment-Toggles und Check-in funktionieren. Alle Texte, Beispieldaten, Übungen und Styles stehen im Quelltext (Template oben, Logik-Klasse `Component` unten).
- `design_reference/KataFit Overview.dc.html`: Canvas mit Design-System und 25 Artboards (alle Screens × Geräte × Themes), die jeweils `KataFit.dc.html` mit festen Props einbetten.
- `design_reference/support.js`: Laufzeit der `.dc.html`-Dateien. Beide Dateien in einem Ordner per Browser öffnen, um sie anzusehen. Nicht ins Produkt übernehmen.
- `screenshots/`: PNG-Exporte aller Artboards (Nummer entspricht der Reihenfolge unten). Mobile in 2×, Tablet/Desktop in 1×.

## Fidelity
**High-fidelity (hifi).** Farben, Typografie, Abstände, Radien und Interaktionen sind final. Pixelgenau nachbauen. Videos/GIFs sind bewusst **gestreifte Platzhalter** (echte Clips fehlen).

---

## Design Tokens

### Farben (CSS Custom Properties, pro Theme gesetzt)
| Token | Dark | Light | Verwendung |
|---|---|---|---|
| `--bg` | `#0F1117` | `#F8FAFC` | Seitenhintergrund |
| `--surface` | `#181B24` | `#FFFFFF` | Karten, Sidebar, Inputs |
| `--raised` | `#232734` | `#EEF2F7` | erhöhte Elemente, Hover, Track-Hintergründe |
| `--text` | `#F3F4F6` | `#0F172A` | Haupttext |
| `--muted` | `#9CA3AF` | `#475569` | Sekundärtext |
| `--line` | `rgba(255,255,255,.09)` | `rgba(15,23,42,.10)` | Rahmen/Trenner |
| `--red` | `#E11D48` | `#E11D48` | Primär-CTA, Karate (Fläche, weißer Text) |
| `--red-hi` | `#F43F5E` | `#F43F5E` | CTA-Hover |
| `--red-soft` | `rgba(244,63,94,.14)` | `rgba(225,29,72,.09)` | getönte Flächen (aktiv, Tags) |
| `--red-text` | `#FB7185` | `#BE123C` | roter Text auf Surface |
| `--green` | `#10B981` | `#10B981` | Fortschritt, Serie, Switch an |
| `--green-soft` | `rgba(16,185,129,.14)` | `rgba(16,185,129,.13)` | |
| `--green-text` | `#34D399` | `#047857` | |
| `--amber` | `#F59E0B` | `#F59E0B` | Gürtel, XP |
| `--amber-soft` | `rgba(245,158,11,.14)` | `rgba(245,158,11,.17)` | |
| `--amber-text` | `#FBBF24` | `#92400E` | |
| `--stripe` | `rgba(255,255,255,.045)` | `rgba(15,23,42,.045)` | Platzhalter-Streifen |
| `--scrim` | `rgba(5,6,10,.66)` | `rgba(15,23,42,.42)` | Overlay-Hintergrund |
| `--shadow` | `0 8px 30px rgba(0,0,0,.4)` | `0 8px 28px rgba(15,23,42,.1)` | Sheet/Drawer |

Die Text-Varianten (`*-text`) sind im Light Mode bewusst dunkler als die Akzentfarben (Kontrast ≥ 4.5:1). Rot-Regel: nur für Handlung & Karate. Jade für Fortschritt/Regeneration/Serie. Gold für Gürtel & XP.

Gürtelfarben: Weiß `#F3F4F6`, Gelb `#FACC15`, Orange `#FB923C`, Grün `#22C55E`, Blau `#3B82F6`, Braun `#92400E`, Schwarz `#0A0B0F` (mit `1px solid rgba(128,128,128,.4)`).

### Typografie
Schrift **Plus Jakarta Sans** (Google Fonts, 400/500/600/700/800), Fallback `system-ui`. Basis 16 px / 1.4.
- Display: 52 / 800 / −0.03em (Brand-Panel). Timer: 108 px (Tablet/Desktop), 76 px (Mobil), 800, `tabular-nums`, −0.04em.
- H1: 34 / 800 / −0.025em (Auth-Titel, Hero-Titel). Seitentitel in Topbar: 32 (Tablet/Desktop), 25 (Mobil), 800.
- H2/H3: 20–24 / 800 / −0.01 bis −0.02em.
- Body: 16–17 / 500–600. Sekundär: 13–15 / 500, `--muted`.
- Eyebrow: 12 / 700 / uppercase / +0.08em.
- Mono-Captions (Platzhalter): `ui-monospace, Menlo`, 11–12 px.

### Radien, Abstände, Größen
- Radien: Chips/Pills 999; Buttons 14–20 (Standard 16, Hero/Player-CTA 20); Karten 22–28 (Standard 26); Inputs 14–16; Bottom-Sheet oben 28.
- Abstände: 4er/8er-Raster. Kartenabstand 20, Karten-Padding 20–24, Grid-Gap 12–20.
- **Touch-Targets ≥ 48 px**. Inputs 56, Primär-Buttons 58–60 (Hero 68, Player-Pause 72), Nav-Items 54–72, Chips 44, Switch 56×32 (ganze Zeile klickbar, ≥ 64 hoch).
- Schatten Hero-CTA: `0 10px 28px rgba(225,29,72,.32)`. Fokus-Ring Inputs: `border-color: var(--red); box-shadow: 0 0 0 3px var(--red-soft)`.

### Breakpoints (Layout wird über Fensterbreite gewählt)
| Gerät | Breite | Navigation | Content-Padding |
|---|---|---|---|
| Mobil | < 700 | Bottom-Bar (4 Items, Höhe 60 + Padding `8 8 14`) | `16 16 24` |
| Tablet | 700–1099 | linke Rail, 96 px breit, Icon + Label (12 px) | `24 32 32` |
| Desktop | ≥ 1100 | Sidebar 264 px (Logo, 4 Items à 54 px, User-Karte unten) + Topbar | `28 40 40` |

Content-Container max. 1120 px, zentriert (Player 1200, Abschluss 1000). Mehrspaltigkeit über `grid-template-columns: repeat(auto-fit, minmax(min(100%, 340px), 1fr))`, kein Media-Query-Zwang.

---

## Screens / Views
Artboard-Nummern = Screenshot-Dateien in `screenshots/`.

### Navigation & Topbar (`hasNav`: Heute, Dojo, Fortschritt, Profil)
- Nav-Items: **Heute** (Home-Icon), **Übungen & Dojo** (Bottom/Rail-Label „Dojo"), **Fortschritt**, **Profil & Geräte** (Label „Profil"). Aktiv: Hintergrund `--red-soft`, Text `--red-text`, Gewicht 800. Inaktiv: `--muted`.
- Topbar zeigt Untertitel + Seitentitel (Heute: „Hallo Petra · Sa., 28. November" / „Bereit für deine Einheit?"), **Gürtel-Badge** („Weißer Gürtel · 9. Kyu", Amber-Pill mit kleiner weißer Gürtel-Leiste), **Streak-Badge** („5 Tage Serie", Jade-Pill mit Flamme) und **Theme-Toggle**.
- Mobil: zwei Zeilen (Titel + Toggle, darunter Badges). Tablet/Desktop: eine Zeile, Badges und Toggle rechts.
- Theme-Toggle: Pill (Padding 3, `--raised`, 1 px `--line`) mit zwei 42-px-Kreisen (Mond = Dark, Sonne = Light). Aktiver Kreis `--red` mit weißem Icon.

### 1. Design-System (`01-design-system.png`)
Referenzblatt: Token-Swatches, Typo-Skala, Komponenten (Buttons, Chips, Switch, Input, XP-Balken), Responsive-Regeln.

### 2. Login (`02` Mobil Dark, `07` Tablet Light, `08` Desktop Dark)
- Theme-Toggle absolut oben rechts (Mobil `top:14 right:16`, sonst `top:24 right:32`).
- Mobil/Tablet: Logo (48-px-Quadrat `--red`, Radius 15, weißes „K" 24/800 + Wortmarke „Kata**Fit**", „Fit" in `--red-text`), darunter Formular, Breite 100 % (Tablet max. 500, zentriert).
- Desktop: zweispaltig (`1.05fr / 1fr`). Links **Brand-Panel** (`--surface`, Padding 56): Logo, Claim „Weniger entscheiden. Mehr trainieren." (52/800), Untertext, Rotation A/B/C als drei Zeilen, unten 7 Gürtel-Balken, dekorativ zwei Kreisringe oben rechts. Rechts Formular max. 440 px, vertikal zentriert.
- Inhalt: H1 „Willkommen zurück" + „Schön, dich zu sehen. Dein Training wartet."; Felder **E-Mail-Adresse**, **Passwort**; Checkbox **Angemeldet bleiben** (28-px-Box, Radius 8, an = `--red`); Link **Passwort vergessen?**; Primär-Button **Bei KataFit anmelden** (60 px, Pfeil-Icon); darunter „Noch kein Konto? **Jetzt registrieren**".

### 3. Registrierung (`03` Schritt 1, `04` Schritt 2)
- Fortschrittsanzeige: zwei 6-px-Balken + „Schritt n von 2".
- Schritt 1: H1 „Konto erstellen", Felder **Vorname**, **Name** (zweispaltig, wrap ab < 150 px), **E-Mail-Adresse**, **Passwort** (Hinweis „Mindestens 8 Zeichen"), **Passwort bestätigen**; Button **Weiter**; Link „Schon ein Konto? Anmelden".
- Schritt 2 (optional): H1 „Was hast du zu Hause?", Hilfetext „…Später im Profil änderbar." Grid (`minmax(150px,1fr)`, Gap 12) aus 6 Kacheln (min. 128 hoch, Radius 20, Icon-Box 48): Boxsack, 2× 3 kg Hanteln, Elastische Fitnessbänder, Bauchmuskeltrainingsrad, Vibrationsboard, Klimmzugstange. Aktiv: `--green-soft`, 1.5 px `--green`, grüner Check-Kreis oben rechts. Buttons **Konto erstellen & starten** und Text-Button **Später auswählen**.

### 4. Passwort vergessen (`05` Formular, `06` Bestätigung)
- „← Zurück zum Login" oben. Formular: H1 „Passwort vergessen?", Text, Feld E-Mail, Button **Reset-Link senden**.
- Bestätigungszustand: grüner 72-px-Kreis mit Check, H1 „Link wurde gesendet", Text „Bitte prüfe dein Postfach: <E-Mail>. Der Link ist 30 Minuten gültig.", Button **Zurück zum Login**, Text-Button „Keine E-Mail erhalten? Erneut senden".

### 5. Heute-Dashboard (`09`/`10` Mobil, `11` Anpassen-Sheet, `12` Tablet, `13`/`14` Desktop)
Zweispaltiges Grid (`minmax(min(100%,340px),1fr)`, Gap 20); Mobil/Tablet-Hochformat einspaltig.
- **Hero-Karte** (Radius 26, Padding 24, `--surface`): Tag-Pill „Tag A" (`--red`, weiß, 28 hoch) + Eyebrow „Kein Nachdenken nötig" (`--red-text`); Titel 34/800 („Karate & Boxsack"); Untertitel; Dauer (Uhr-Icon in `--green-text` + „28 Min." 34/800); Geräte-Chips (36 hoch, Icon in `--red-text`, `--raised`); **Primär-Button „Heutiges Training starten"** (68 hoch, Radius 20, 20/800, Play-Icon, roter Schatten). Dekor: zwei Kreisringe oben rechts (260 px/26 px Rand und 160 px/2 px Rand, `--red-soft`).
- **Schnellaktionen** (Grid `minmax(min(100%,210px),1fr)`, Gap 12; Karten 80 hoch, Radius 20, Icon-Box 48): **„Heute nur 10 Minuten"** / „Hält deine Serie am Leben" (Flamme, grün). Aktiv: `--green-soft`, 1 px `--green`, Titel „10-Minuten-Modus aktiv", Untertitel „Tippen zum Zurücksetzen". **„Geräte & Fokus anpassen"** / „Heute gezielt wählen" (Sliders-Icon).
- **Heutiger Ablauf** (4 Phasen, Kopf „4 Phasen · 28 Min."): Zeilen (Radius 18, Padding 14, `--raised`) mit Nummernkreis 38 px, Name 16/700, Beschreibung 13 px, Minuten rechts („4′"). Phasen-Grid `minmax(min(100%,230px),1fr)`.
- **Equipment-Schnellzugriff** (nur Tablet/Desktop): 6 Kacheln, heute genutzte rot getönt („Heute dabei"), andere gedimmt („Heute nicht"); Link „Verwalten" → Profil.
- Overlay „Geräte & Fokus anpassen": Mobil Bottom-Sheet (max. 90 %, Radius oben 28), sonst rechter Drawer 480 px. Inhalt: Fokus-Karten A/B/C (Radio-Karten, 72 hoch), „Heute nutzen" (Gerätechips, Mehrfachauswahl), Button **Übernehmen**.

Rotation (Daten):
| Tag | Titel | Untertitel | Min. | Geräte | Phasen (Min.) |
|---|---|---|---|---|---|
| A | Karate & Boxsack | Technik + Cardio | 28 | Boxsack | Warm-up 4, Karate-Technik 10, Kraft & Cardio 10, Cool-down & Dehnen 4 |
| B | Kraft & Core | Hanteln, Bänder, Klimmzugstange, Bauchrad | 30 | Hanteln, Bänder, Klimmzugstange, Bauchrad | Warm-up 5, Oberkörper 10, Core & Zug 10, Cool-down & Dehnen 5 |
| C | Mobilität & Dehnen | Vibrationsboard + Karate-Stretch | 22 | Vibrationsboard | Warm-up 3, Vibrationsboard 7, Karate-Stretch 8, Atmung & Cool-down 4 |

10-Minuten-Modus: Dauer 10, Phasenminuten 2/4/3/1, Untertitel „Mini-Einheit: kurz, aber die Serie lebt weiter".

### 6. Workout-Player (`15` Mobil, `16` Tablet quer, `17` Desktop Light)
Vollbild ohne Navigation, lesbar aus ~2 m.
- Kopfzeile: Button **Training beenden** (Mobil „Ende", 52 hoch, X-Icon), Mitte „Übung 3 von 10 · Phase: **Karate-Technik**" (Phase in `--red-text`), Sound-Button 52×52 (Lautsprecher/stumm).
- Gesamtfortschritt: 10 Segmente (Höhe 10, Gap 5): erledigt `--green`, aktuell `--red`, offen `--raised`.
- Titel (30 Mobil / 44 sonst, 800) + Badges (Kategorie-Tag, Geräte-Badge).
- Zweispaltig (`minmax(min(100%,400px),1fr)`, Gap 24):
  - **Timer**: SVG-Ring (viewBox 200, r = 90, Strichstärke 12, Track `--raised`, Fortschritt `--red`, rund, startet oben, entleert sich linear in 1 s), max. 270/340/380 px; Zahl „00:28" + „von 00:45". Buttons: **Pause/Fortsetzen** (72 hoch, volle Breite, rot), darunter **+15 Sek.** und **Überspringen** (60 hoch, 50/50).
  - **Übungskarte**: Medien-Platzhalter (Höhe 150 Mobil / 230, Streifen, Play-Kreis 64 px, Mono-Caption „VIDEO / GIF · <Name>"), Eyebrow „Auf diese 3 Dinge achten", drei nummerierte Hinweise (17/20 px, 600).
- Unten: **„Als Nächstes"-Leiste** (Radius 20): „DANACH 20 Sek. Pause → <nächste Übung>" bzw. „Letzte Übung – gleich geschafft".
- Sequenz Tag A (10 Übungen): Armkreisen 30 s, Hampelmann (sanft) 40, Mae-Geri 45, Gedan-Barai 45, Oi-Zuki 45, Gyaku-Zuki am Boxsack 60, Boxsack-Kombination 60, Boxsack-Intervall 45, Hüftöffner im Reiterstand 45, Schulter- & Nackendehnung 45. Phasen: Übung 1–2 Warm-up, 3–5 Karate-Technik, 6–8 Kraft & Cardio, 9–10 Cool-down & Dehnen.

### 7. Abschluss & Check-in (`18` Mobil, `19` Desktop)
Zweispaltig (`minmax(min(100%,400px),1fr)`, max. 1000 px).
- Links: grüner 84-px-Kreis mit Check, „Stark gemacht, Petra!", „Einheit A · Karate & Boxsack · 28 Min."; zwei Kacheln: **+85 Dojo-XP verdient** (Amber), **6 Tage Serie · neu** (Jade); Gürtelbalken „Weiß → Gelb · 8. Kyu", „425 / 500 XP" (16 hoch, `--amber`), „Noch 75 XP bis zum Gelben Gürtel". Im 10-Minuten-Modus +40 XP.
- Rechts: „Wie fühlen sich deine Gelenke & deine Energie heute an?", zwei Skalen **Gelenke** (steif / Schmerzen ↔ geschmeidig) und **Energie** (erschöpft ↔ voller Energie), je 5 Buttons (84 hoch, Radius 18) mit einfachem Gesicht (Kreis, zwei Augenpunkte, Mundbogen von traurig bis froh) + Zahl 1–5. Gewählt: 2 px `--red`, `--red-soft`.
- Rückmeldung nach Auswahl beider Skalen: Wert ≤ 2 bei Gelenken oder Energie → Amber-Hinweis „Verstanden. Wir planen die nächste Einheit etwas sanfter." sonst Jade „Super. Die nächste Einheit läuft wie geplant." Button **Speichern & fertig** → Heute.

### 8. Dojo / Übungs-Bibliothek (`20` Mobil, `21` Detail Mobil, `22` Drawer Desktop)
- Suchfeld (56 hoch, Lupe links, Placeholder „Übung suchen, z. B. Mae-Geri").
- Filter-Chips (44 hoch, Radius 999): Kategorie **Alle, Karate-Technik, Kraft, Cardio, Dehnen, Warm-up** und Gerät **Alle Geräte, Boxsack, Hanteln 3 kg, Fitnessbänder, Bauchrad, Vibrationsboard, Klimmzugstange**. Aktiv: `--red-soft`, 1 px `--red`. Mobil horizontal scrollbar, sonst umbrechend. Einfachauswahl je Zeile. Filter sind UND-verknüpft, Suche matcht auf den Namen.
- Zähler „n Übungen". Grid `repeat(auto-fill, minmax(min(100%,250px),1fr))`, Gap 14. Karte (Radius 22): Streifen-Thumbnail 96 hoch mit Kategorie-Tag, Titel 17/800, Gerät mit Icon, Zeile aus Gürtelpunkt + Gürtelstufe und Dauer „45 Sek.". Hover: Rand `--red`.
- **Detail** (Tippen auf Karte): Mobil Bottom-Sheet, sonst Drawer 480 px. Inhalt: Kategorie-Tag, Titel 26/800, Schließen-Button 48, Medien-Platzhalter 170 hoch, Chips (Gerät, Gürtelstufe in Amber, Dauer), „Ziel & Fokus", **Schritt für Schritt** (nummeriert, 4 Schritte).
- Kategorie-Tag-Farben: Karate-Technik rot (`--red-soft`/`--red-text`), Dehnen jade, Rest neutral (`--raised`).

### 9. Fortschritt (`23` Mobil, `24` Desktop Light)
- **Gürtel-Pfad** (volle Breite): 7 Spalten (Weiß → Schwarz), je 20 px hoher Gürtelbalken (Radius 5) + Label (11.5 Mobil / 14). Aktuell (Weiß): Opacity 1, Doppelring `0 0 0 3px var(--surface), 0 0 0 5px var(--red)`, Label rot/800. Übrige Opacity .5. XP: „340 / 500 XP" (38/800, `--amber-text`), 16-px-Balken (68 %), Box „Nächster Meilenstein: Gelber Gürtel in 160 XP · ca. 3 Einheiten".
- **Kennzahlen** (3 Kacheln): 3 Trainings diese Woche, 80 Aktive Minuten, 12 Längste Serie (Tage).
- **Trainings pro Woche**: 8 Balken KW41–48 (Werte 2,3,3,2,3,3,2,3; Ziel 3; aktuelle Woche rot, übrige Jade .75), Höhe 120 px.
- **Kalender** November 2026 (Mo–So, Monat beginnt Sonntag): absolvierte Tage Jade mit Buchstabe A/B/C (3B, 5C, 8A, 10B, 12C, 14A, 19B, 21C, 23A, 25B, 27C), heute (28, Tag A) mit 2 px `--red`, Zukunft gedimmt. Darunter „Zuletzt": 3 Einheiten mit Datum, Plan, Dauer und „Gelenke n/5".

### 10. Profil & Geräte (`25` Mobil Light, `26` Desktop Dark)
- Profilkarte: Avatar 64 px „PW", Name „Petra Winter", E-Mail, „Weißer Gürtel · 340 XP".
- **Mein Equipment**: 6 Zeilen (min. 64 hoch, Icon-Box 44) mit Switch (56×32, an = `--green` + weißer Knopf rechts, aus = `--raised` + grauer Knopf links). Ganze Zeile ist Button.
- **Darstellung**: Segment „Dark Mode / Light Mode" (zwei 52-px-Buttons in `--raised`-Container, aktiv `--surface`).
- **Sound & Erinnerungen**: Switches „Gong bei Start & Ende", „Countdown-Töne" (letzte 3 Sekunden), „Trainingserinnerung" (Heute, 18:00 · nur an Trainingstagen); Segment **Lautstärke** Leise / Mittel / Laut.
- Button **Abmelden** (58 hoch, Rand `--line`, Text `--red-text`, Hover `--red-soft`) → Login.

---

## Interactions & Behavior
- **Navigation**: Login/Registrierung (Schritt 2: „Konto erstellen" oder „Später auswählen") → Heute. Hero-Button → Player. Letzte Übung/„Überspringen" der letzten Übung → Abschluss. „Speichern & fertig" → Heute. „Abmelden" → Login. „Training beenden" → Heute.
- **Timer**: 1 Hz. Bei 0 automatisch nächste Übung (`left = dur` der Übung). **+15 Sek.** addiert 15 s. **Überspringen** → nächste Übung. **Pause/Fortsetzen** toggelt (Icon + Label wechseln). Sound-Button schaltet den Gong stumm (Gong selbst im Prototyp nicht implementiert: Audio ergänzen: Start/Ende jeder Übung, Countdown-Töne letzte 3 s).
- **Theme**: Toggle in Topbar, Auth (oben rechts) und Profil. Theme-Wahl persistieren (localStorage) und beim Start `prefers-color-scheme` nur als Fallback; Default = Dark.
- **Responsive**: Layout wählt Navigation nach Breite (siehe Breakpoints). Content mit Grid-`auto-fit`.
- **Hover/Focus**: Primär-Button Hover `--red-hi`; Sekundärkarten Hover `--raised`; Inputs Fokus-Ring (siehe Tokens). Fokus-sichtbar für Tastatur überall ergänzen.
- **Overlays**: Scrim `--scrim` schließt per Klick; zusätzlich Esc ergänzen. Panels scrollen intern.
- **Animation**: Timer-Ring `stroke-dashoffset 1s linear`. Sonst keine Animation vorgesehen, Übergänge bei Bedarf ≤ 200 ms ease-out.
- **Formulare**: Prototyp ohne Validierung. Empfohlen: E-Mail-Format, Passwort ≥ 8 Zeichen, Passwörter identisch (Inline-Fehler unter dem Feld in `--red-text`, Feldrahmen `--red`). „Reset-Link senden" zeigt den Bestätigungszustand; „Erneut senden" wiederholt.
- **Check-in-Logik**: Werte ≤ 2 (Gelenke oder Energie) sollen die nächste Einheit sanfter machen (z. B. weniger Intensität, Cardio/Sprünge reduzieren). Die genaue Anpassungsregel ist Produktentscheidung.

## State Management
- Global: `theme` ('dark'|'light'), `session`/Auth-User, `equipment: {bag, dumb, band, wheel, vib, bar}` (boolean, persistiert), Einstellungen `gong`, `countdown`, `reminder`, `volume` (1–3), `xp`, `streak`, `belt`, Einheiten-Historie (Datum, Tag A/B/C, Dauer, Gelenke 1–5, Energie 1–5).
- Heute: `focus` ('A'|'B'|'C', serverseitig aus Rotation abgeleitet), `tenMinuteMode` (boolean), `gearSelection` (null = Plan-Standard, sonst Array).
- Player: `exerciseIndex`, `secondsLeft`, `running`, `soundOn`. Beim Start `exerciseIndex = 0`, `secondsLeft = Dauer`.
- Abschluss: `joint`, `energy` (0 = offen, 1–5).
- Dojo: `category`, `gear`, `query`, `openExerciseId`.
- Auth: `registerStep` (1|2), `resetSent`.
- Datenabruf: Übungskatalog, Plan (Rotation + Equipment-Filter), Historie/XP, Einstellungen. Der Prototyp nutzt statische Daten. Bei Equipment-Änderung Pläne nur mit verfügbaren Geräten erzeugen.
- PWA: Manifest, Service Worker, Offline-Cache für Katalog und aktuellen Plan (Training am Boxsack ohne Netz), Wake Lock im Player.

## Übungs-Katalog (Prototyp-Daten, 15 Einträge)
Felder: `id, name, cat, gear[], dur(Sek.), belt, phase, focus, steps[4], tips[3]`. Vollständige Texte (Schritte, Hinweise) stehen im Array `EX` in `design_reference/KataFit.dc.html`.
Armkreisen (Warm-up), Hampelmann (sanft) (Warm-up), Mae-Geri – Vorwärtskick (Karate-Technik, Boxsack), Gedan-Barai – Abwehr unten (Karate-Technik), Oi-Zuki – Fauststoß (Karate-Technik, Boxsack), Gyaku-Zuki am Boxsack (Cardio), Boxsack-Kombination (Cardio), Boxsack-Intervall (Cardio), Hüftöffner im Reiterstand (Dehnen), Schulter- & Nackendehnung (Dehnen), Schulterdrücken mit 3 kg Hanteln (Kraft), Rudern mit Fitnessband (Kraft), Klimmzug – langsames Ablassen (Kraft, Klimmzugstange), Bauchrad – kniend (Kraft), Kniebeuge auf dem Vibrationsboard (Dehnen).
Beispiel Mae-Geri: Hinweise „Standbein leicht beugen", „Hüfte eindrehen", „Körperspannung halten"; Gürtelstufe „Weiß · 9. Kyu"; Fokus „Hüftbeuger, Oberschenkel, Gleichgewicht".

## Assets
- **Schrift**: Plus Jakarta Sans (Google Fonts).
- **Icons**: einfache Linien-Icons (24×24, Strich 2, runde Enden), im Prototyp als SVG-Pfade im Objekt `IC` und `GEAR` (Boxsack, Hanteln, Bänder, Bauchrad, Vibrationsboard, Klimmzugstange). Gegen die Icon-Bibliothek der Ziel-Codebase tauschen (z. B. Lucide: home, list, bar-chart, user, sun, moon, flame, play, pause, skip-forward, plus, volume-2, check, arrow-right, x, search, clock, log-out, sliders-horizontal).
- **Logo**: provisorisch (rotes Quadrat mit „K" + Wortmarke), kein finales Branding.
- **Bilder/Video**: keine. Gestreifte Platzhalter für Übungsvideos/GIFs (`repeating-linear-gradient(135deg, var(--stripe) 0 12px, transparent 12px 24px)` auf `--raised`). Echte Clips ergänzen.
- Alle Personen- und Beispieldaten (Petra Winter, XP, Kalender, Serie) sind **fiktiv**.

## Files
- `design_reference/KataFit.dc.html`: Prototyp (Template + Logik; Props `screen`, `theme`, `device`, `focus`, … steuern den Startzustand).
- `design_reference/KataFit Overview.dc.html`: Design-System + alle Artboards.
- `design_reference/support.js`: Laufzeit für die `.dc.html`-Dateien.
- `screenshots/01–26`: Referenzbilder (siehe Liste):
  01 Design-System · 02 Login Mobil Dark · 03 Registrierung 1/2 · 04 Registrierung 2/2 Equipment · 05 Passwort vergessen Light · 06 Link gesendet Light · 07 Login Tablet Light · 08 Login Desktop Dark · 09 Heute Mobil Dark · 10 Heute Mobil Light (Tag B) · 11 Fokus-Sheet Mobil · 12 Heute Tablet Dark (Tag C) · 13 Heute Desktop Dark · 14 Heute Desktop Light · 15 Player Mobil · 16 Player Tablet quer · 17 Player Desktop Light · 18 Abschluss Mobil · 19 Abschluss Desktop Light (sanfte Anpassung) · 20 Dojo Mobil · 21 Übungs-Detail Mobil Light · 22 Dojo + Drawer Desktop · 23 Fortschritt Mobil · 24 Fortschritt Desktop Light · 25 Profil Mobil Light · 26 Profil Desktop Dark.

## Offene Punkte
- Tablet-Varianten für Dojo, Fortschritt und Profil sind nicht separat gemockt. Sie ergeben sich aus den Layout-Regeln (Rail + 2-Spalten-Grid).
- Echte Übungsvideos, finales Logo, Audio (Gong/Countdown) und die Regel zur sanften Anpassung nach dem Check-in fehlen.
- Mobile Artboards in `screenshots/` sind teils höher als ein Telefon (Scroll-Ansicht, z. B. 390×1100). Die echte App scrollt den Inhaltsbereich zwischen Topbar und Bottom-Bar.
