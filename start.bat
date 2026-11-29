@echo off
REM ============================================================
REM  KataFit - lokale Entwicklungsumgebung starten
REM  Backend:  http://localhost:8709  (php artisan serve)
REM  Frontend: Vite Dev-Server auf Port 6700 (Hot Reload)
REM  Queue:    Worker fuer E-Mails (Passwort-Reset)
REM ============================================================
setlocal
cd /d "%~dp0"
title KataFit Starter

if not exist vendor (
    echo [KataFit] Installiere PHP-Abhaengigkeiten ...
    call composer install --no-interaction
)
if not exist node_modules (
    echo [KataFit] Installiere Node-Abhaengigkeiten ...
    call npm install
)
if not exist .env (
    echo [KataFit] Erzeuge .env ...
    copy .env.example .env >nul
    php artisan key:generate
)
if not exist database\database.sqlite (
    type nul > database\database.sqlite
)

echo [KataFit] Datenbank migrieren und Stammdaten (Geraete, Uebungen) einspielen ...
php artisan migrate --force --seed

start "KataFit-Server" cmd /k php artisan serve --host=127.0.0.1 --port=8709
start "KataFit-Vite" cmd /k npm run dev
start "KataFit-Queue" cmd /k php artisan queue:listen --tries=1

echo [KataFit] Warte auf Server ...
timeout /t 4 /nobreak >nul
start "" http://localhost:8709

echo.
echo [KataFit] Laeuft auf http://localhost:8709
echo [KataFit] Demo-Login: demo@katafit.test / katafit123
echo [KataFit] Stoppen mit stop.bat
endlocal
