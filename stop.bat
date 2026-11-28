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

REM Falls noch Prozesse auf den Ports lauschen (8709 = PHP, 5173 = Vite)
for /f "tokens=5" %%p in ('netstat -ano ^| findstr ":8709 " ^| findstr LISTENING') do taskkill /PID %%p /T /F >nul 2>&1
for /f "tokens=5" %%p in ('netstat -ano ^| findstr ":5173 " ^| findstr LISTENING') do taskkill /PID %%p /T /F >nul 2>&1

REM Vite-Hot-Datei entfernen, sonst laedt Laravel weiter vom (gestoppten) Dev-Server
if exist public\hot del /q public\hot

echo [KataFit] Gestoppt.
endlocal
