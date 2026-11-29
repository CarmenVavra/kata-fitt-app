# Deployment auf netcup – katafit.caryssa.at

Nach der einmaligen Einrichtung reicht **ein Befehl** (in der Git Bash), um den aktuellen Stand online zu stellen:

```bash
./deploy.sh
```

Das Skript prüft den Git-Stand und führt Tests, Pint und Larastan aus. Dann baut es lokal ein Release
(`git archive` + Composer ohne Dev-Pakete + `npm run build`), lädt es per `scp` hoch und schaltet es per `ssh` scharf:
Migrationen, Stammdaten (Geräte, Körperbereiche, Übungskatalog), Event-Cache und ein atomarer Wechsel des Symlinks `app`.
Die Übungsvideos aus `public/exercise-media/` werden getrennt abgeglichen – hochgeladen wird nur, was neu oder geändert ist.
Auf dem Server werden **weder git noch Composer noch Node** gebraucht – nur PHP ≥ 8.2 und eine Shell.
Deployt wird immer der letzte Commit (`HEAD`), nie der Arbeitsordner.

Benötigt werden lokal `git`, `php`, `composer`, `npm`, `ssh`, `scp` und `tar`.

---

## Einmalige Einrichtung

### 1. Lokal

```bash
cp .deploy.env.example .deploy.env
```

In `.deploy.env` die SSH-Daten eintragen (`DEPLOY_USER`, `DEPLOY_HOST`, optional `DEPLOY_PHP`). Die Datei steht in `.gitignore`.
Mit SSH-Schlüssel fragt das Deployment nicht ständig nach dem Passwort (`ssh-keygen -t ed25519`, Public Key in Plesk eintragen).

### 2. netcup / Plesk (Subdomain `katafit.caryssa.at`)

1. **PHP 8.3** einstellen und `open_basedir` auf `{WEBSPACEROOT}{/}{:}{TMP}{/}` setzen – sonst liefert jede Seite einen 500-Fehler.
2. **Dokumentstamm:** `katafit.caryssa.at/app/public`
3. **SSL:** Let's-Encrypt-Zertifikat aktivieren und „HTTP → HTTPS umleiten“ einschalten.
4. **Postfach** für „Passwort vergessen“ (Absender = Postfach, z. B. `admin@caryssa.at`).

### 3. Server vorbereiten

```bash
./deploy.sh --setup
```

Legt `~/katafit.caryssa.at/katafit-app/` an (`releases/`, `shared/storage/`, `shared/database/database.sqlite`,
`shared/exercise-media/`, `shared/.env`). Die `.env` entsteht aus `.env.production.example` mit frischem `APP_KEY`;
`MAIL_*` und `LEGAL_*` werden aus der lokalen `.env` übernommen (Platzhalter in `[…]` nicht).
Danach `shared/.env` prüfen und die **`LEGAL_*`-Angaben** für Impressum und Datenschutz ausfüllen.
Der Befehl kann gefahrlos mehrfach laufen, eine vorhandene `.env` bleibt unverändert.

### 4. Erstes Deployment und erste Admin-Person

```bash
./deploy.sh
```

Beim ersten Mal wird der von Plesk angelegte Ordner `katafit.caryssa.at/app` zur Seite geschoben (`app.plesk-<datum>`)
und durch den Symlink auf das erste Release ersetzt.

Registrieren geht nur mit Einladungscode. Die erste Admin-Person per SSH anlegen:

```bash
ssh hosting123456@<host>
cd ~/katafit.caryssa.at/app
/usr/local/php83/bin/php artisan katafit:admin                     # Admin-Einladungscode + Link ausgeben
/usr/local/php83/bin/php artisan katafit:admin du@example.at \
    --name="Vorname Nachname" --password='vorlaeufig'              # oder Konto direkt anlegen
```

Ein direkt angelegtes Passwort nach dem ersten Login unter **Profil → Passwort ändern** ersetzen.
Weitere Personen lädst du danach in der App unter **Verwaltung** ein.

---

## Alltag

| Was | Wie |
| --- | --- |
| Neue Version online stellen | Änderungen committen, dann `./deploy.sh` |
| Nur den Build prüfen | `./deploy.sh --build-only` (lädt nichts hoch) |
| Ohne Videoabgleich | `./deploy.sh --skip-media` |
| Notfall ohne Tests | `./deploy.sh --skip-tests` |
| Neue Übungsvideos | Datei `<slug>.mp4` in `public/exercise-media/` legen, dann `./deploy.sh` |
| Logs | `~/katafit.caryssa.at/katafit-app/shared/storage/logs/laravel-*.log`, PHP-Fehler in `/logs/katafit.caryssa.at/error_log` |
| Backup | `shared/database/database.sqlite` herunterladen |
| Rollback | `cd ~/katafit.caryssa.at && ls katafit-app/releases`, dann `ln -sfn katafit-app/releases/<älteres-release> app` (Migrationen werden nicht zurückgedreht) |

## Struktur auf dem Server

```
~/katafit.caryssa.at/
├── app -> katafit-app/releases/20261129-230000-abc1234    ← Dokumentstamm: app/public
└── katafit-app/
    ├── releases/                                        ← die letzten 5 Releases
    ├── shared/
    │   ├── .env
    │   ├── database/database.sqlite                     ← SQLite (bleibt bei jedem Release)
    │   ├── exercise-media/                              ← Übungsvideos (verlinkt nach public/exercise-media)
    │   └── storage/                                     ← Logs, Sessions, Caches
    └── uploads/                                         ← temporär während des Deployments
```

## Fehlersuche

- **„Kein PHP >= 8.2 gefunden“:** Pfad aus Plesk (z. B. `/usr/local/php83/bin/php`) als `DEPLOY_PHP` in `.deploy.env` eintragen.
- **500-Fehler:** `/logs/katafit.caryssa.at/error_log` und `shared/storage/logs` prüfen. Bei „open_basedir restriction“ Schritt 2.1 nachholen; sonst `APP_KEY` in `shared/.env` kontrollieren.
- **Chroot-Shell:** Die SSH-Shell sieht andere absolute Pfade als der Webserver. Deshalb sind alle Links relativ und es gibt kein `config:cache`, `view:cache` oder `route:cache`.
- **Passwort-Mails kommen nicht an:** `MAIL_*` in `shared/.env` prüfen; Absender muss das Postfach sein.
- **Migration schlägt fehl:** Das alte Release bleibt aktiv, der Wartungsmodus wird beendet. Fehler beheben, committen, erneut deployen.
