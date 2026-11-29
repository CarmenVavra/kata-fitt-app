# KataFit

Karate, Kraft & Dehnen für zu Hause – eine Progressive Web App (PWA) auf **Laravel 12**, Blade, Tailwind CSS 4 und Alpine.js.
Ein Vorschlag pro Tag, ein großer Button: Die App rotiert automatisch zwischen drei Trainingstagen und passt sich an Gelenke & Energie an.

| Tag | Fokus | Dauer |
|---|---|---|
| A | Karate & Boxsack (Technik + Cardio) | 28 Min. |
| B | Kraft & Core (Hanteln, Bänder, Klimmzugstange, Bauchrad) | 30 Min. |
| C | Mobilität & Dehnen (Vibrationsboard + Karate-Stretch) | 22 Min. |

## Lokale Einrichtung (Windows)

Voraussetzungen: PHP ≥ 8.2 (getestet mit 8.2.12 / XAMPP), Composer, Node.js ≥ 20.

```powershell
.\start.bat
```

`start.bat` installiert fehlende Abhängigkeiten, legt `.env` und die SQLite-Datenbank an, migriert, spielt Geräte, Übungen und eine Demo-Nutzerin ein und startet:

- **Server** auf http://localhost:8709 (`php artisan serve`)
- **Vite** Dev-Server (Hot Reload)
- **Queue-Worker** (Passwort-Reset-Mails; lokal landen Mails in `storage/logs/laravel.log`)

Demo-Login (nur `APP_ENV=local`): `demo@katafit.test` / `katafit123`

Stoppen:

```powershell
.\stop.bat
```

## Qualitätssicherung

```powershell
php artisan test
```

```powershell
./vendor/bin/pint
```

```powershell
./vendor/bin/phpstan analyse
```

```powershell
npm run build
```

## Architektur

| Bereich | Dateien |
|---|---|
| Fachkonfiguration (Rotation, Phasen, XP, Gürtel) | `config/katafit.php` |
| Workout-Erzeugung, Körperbereich-Fokus, „Alternative für diesen Bereich“ | `app/Services/WorkoutGeneratorService.php` |
| Übungs-Generator (Gerät / Körperbereich) | `app/Services/ExerciseGeneratorService.php`, `app/Services/ExerciseGeneration/*`, Vorlagen in `database/data/exercise_templates.php` |
| Deduplizierung | `app/Support/CanonicalKey.php`, `app/Services/ExerciseGeneration/ExerciseDeduplicator.php` |
| Geräte-Verwaltung (CRUD) | `app/Services/EquipmentService.php`, `app/Actions/ProvisionEquipment.php` |
| Abschluss, XP, Serie, Check-in | `app/Services/WorkoutCompletionService.php` |
| Fortschritts-Kennzahlen | `app/Services/ProgressService.php` |
| Übungskatalog (58 Übungen, deutsch) | `database/data/exercises.php`, `database/seeders/ExerciseSeeder.php` |
| Geräte & Körperbereiche | `database/seeders/EquipmentSeeder.php`, `database/seeders/BodyRegionSeeder.php` |
| Controller / Form Requests / API Resources | `app/Http/Controllers`, `app/Http/Requests`, `app/Http/Resources` |
| Views & Blade-Komponenten | `resources/views`, `resources/views/components` |
| Alpine-Komponenten (Player, Dojo, Theme, Profil) | `resources/js/components` |
| Design-Tokens (Dark/Light) | `resources/css/app.css` |
| PWA | `public/manifest.webmanifest`, `public/sw.js`, `public/app-icons/` |
| Rechtstexte (LEGAL-Platzhalter) | `config/legal.php`, `.env` → `LEGAL_*` |
| Einladungen & Nutzerverwaltung | `app/Services/InvitationService.php`, `app/Services/UserManagementService.php`, `app/Http/Controllers/Admin`, `/verwaltung` |

### Fachlogik in Kürze

- **Rotation:** Der nächste Tag folgt auf die letzte *reguläre* Einheit (A → B → C → A). 10-Minuten-Einheiten halten die Serie, verschieben die Rotation aber nicht.
- **Equipment:** Jede Nutzerin bekommt bei der Registrierung eine eigene, bearbeitbare Kopie des Standard-Equipments (`equipment.user_id`), kann eigene Geräte anlegen und Geräte löschen. Eigene Übungen eines gelöschten Geräts werden archiviert. Es werden nur Übungen mit aktiven (bzw. heute gewählten) Geräten genutzt; „Ohne Gerät“ geht immer.
- **Körperbereiche:** `body_regions` + Pivot `exercise_body_region` (`is_primary`, `focus_weight`). Auf „Heute“ lässt sich ein Fokus wählen; der Generator bevorzugt passende Übungen, die 4 Phasen bleiben.
- **Übungs-Generator:** kombiniert Bewegungsvorlagen mit Variationen (Tempo, Stand, Griff, Intensität). Provider austauschbar (`KATAFIT_EXERCISE_PROVIDER`, Interface `ExerciseIdeaProvider`, z. B. für eine KI); bei Fehlern greifen immer die lokalen Vorlagen.
- **Keine Duplikate:** normalisierter `canonical_key` (Kleinschreibung, Umlaute, Füllwörter, Endungen, Wortreihenfolge) plus Abgleich Gerät + primärer Körperbereich + Namensähnlichkeit. Innerhalb einer Einheit kommt jede Übung höchstens einmal vor; Übungen der letzten 3 Einheiten werden nachrangig gewählt.
- **Sanfte Anpassung:** Liegt beim letzten Check-in *Gelenke* oder *Energie* bei ≤ 2, enthält die nächste Einheit nur Übungen mit Intensität ≤ 2, keine Sprünge und 30 statt 20 Sek. Pause.
- **Gürtel & XP:** +85 XP pro Einheit, +40 XP im 10-Minuten-Modus. Gürtel: Weiß 0 · Gelb 500 · Orange 1200 · Grün 2200 · Blau 3500 · Braun 5000 · Schwarz 7000 XP. Übungen höherer Gürtelstufen werden erst freigeschaltet.
- **Nur auf Einladung:** Registrieren geht ausschließlich mit einem Einladungscode (`KATA-XXXX-XXXX`, einmal einlösbar, 7/14/30 Tage gültig). Die Rolle (Nutzer:in oder Admin) legt die Admin-Person beim Erstellen fest. Admins verwalten Codes und Konten unter `/verwaltung`; die letzte Admin-Person kann weder herabgestuft noch gelöscht werden.
- **Serie:** zählt Trainingstage, solange zwischen zwei Einheiten höchstens 2 Tage liegen (Training alle 1–2 Tage).

## Deployment (netcup)

Live unter **https://katafit.caryssa.at** (Dokumentstamm `katafit.caryssa.at/app/public`). Ausführlich: [DEPLOYMENT.md](DEPLOYMENT.md).

1. `.deploy.env` aus `.deploy.env.example` anlegen – wird nicht eingecheckt.
2. Einmalig `./deploy.sh --setup` (Ordner, SQLite, `shared/.env` mit `APP_KEY`).
3. `./deploy.sh` – Tests → Build → Upload → Videos abgleichen → Migrationen + Stammdaten → Symlink-Wechsel.
4. **Erste Admin-Person** einrichten (einmalig, auf dem Server):
   - `php artisan katafit:admin` → gibt einen Admin-Einladungscode samt Link aus; damit registrieren.
   - `php artisan katafit:admin name@example.de --name="Vorname Nachname" --password='…'` → legt ein Admin-Konto direkt an.
   - `php artisan katafit:admin name@example.de` → macht ein bestehendes Konto zur Admin.

> Vor dem Go-Live **Impressum und Datenschutzerklärung** über die `LEGAL_*`-Variablen vervollständigen.

## Offene Punkte

- Übungsvideos/GIFs sind gestreifte Platzhalter (wie im Design).
- „Trainingserinnerung“ wird gespeichert, verschickt aber noch keine Push-Benachrichtigung.

---

## Hinweis: Laravel Boost MCP

Für Claude Code empfiehlt sich optional `laravel/boost` als MCP-Server (Live-Zugriff auf DB-Struktur und Tinker):

```powershell
composer require laravel/boost --dev
```
