# Übungsvideos

Hier liegen die selbst gehosteten Clips (kein YouTube, keine Datenübertragung an Dritte).

**Dateiname = Übungs-Slug** aus `database/data/exercises.php`, z. B.:

```
armkreisen.mp4
mae-geri.webm
mae-geri.mp4      (optional zusätzlich, beste Kompatibilität)
mae-geri.jpg      (optional: Vorschaubild, auch .webp / .png)
```

Empfehlung: kurze Endlos-Loops (5–15 Sek.), ohne Ton, max. ~720p, möglichst < 2 MB.
Beispiel zum Verkleinern mit ffmpeg:

```
ffmpeg -i original.mov -an -vf "scale=-2:720" -c:v libx264 -crf 28 -preset slow -movflags +faststart mae-geri.mp4
```

Liegt eine Datei hier, zeigen Workout-Player und Dojo automatisch das Video statt des Platzhalters.
