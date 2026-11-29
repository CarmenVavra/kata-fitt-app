@echo off
REM ============================================================
REM  KataFit - lokale Entwicklungsumgebung stoppen
REM ============================================================
setlocal
cd /d "%~dp0"

echo [KataFit] Stoppe Server, Vite und Queue ...
taskkill /FI "WINDOWTITLE eq KataFit-Server*" /T /F >nul 2>&1
taskkill /FI "WINDOWTITLE eq KataFit-Vite*" /T /F >nul 2>&1
taskkill /FI "WINDOWTITLE eq KataFit-Queue*" /T /F >nul 2>&1

REM Falls noch Prozesse auf den Ports lauschen (8709 = PHP, 6700 = Vite)
powershell -NoProfile -Command "Get-NetTCPConnection -LocalPort 8709,6700 -State Listen -ErrorAction SilentlyContinue | ForEach-Object { Stop-Process -Id $_.OwningProcess -Force -ErrorAction SilentlyContinue }"

REM Vite-Hot-Datei entfernen, sonst laedt Laravel weiter vom (gestoppten) Dev-Server
if exist public\hot del /q public\hot

echo [KataFit] Gestoppt.
endlocal
