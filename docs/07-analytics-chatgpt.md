# PHINIX.MEDIA auf dem bestehenden Server aktualisieren

Dieses Update basiert auf `main` bei `8bdc68f`. Alle 14 Inhaltsseiten und beide lokalen Statistikdateien stimmen mit dem kombinierten Update „Analytics und ChatGPT“ vom 13. Dezember 2026 überein. Das ZIP wird beim Einsatz dieses Branches nicht benötigt. Der Verifizierungs-Tag für das ChatGPT-Unternehmensprofil steht bereits im Kopf der Startseite.

## Vor dem Start

- Im vorhandenen Projektordner mit `git status --short` auf lokale Änderungen prüfen. Die bestehende `.env` und die Port- und Proxy-Einstellungen beibehalten. Bei eigenen Änderungen diese zuerst sichern und abgleichen.
- In Analytics die Datenaufbewahrung von zwei Monaten, das ausgeschaltete Zurücksetzen bei neuer Aktivität und die deaktivierten Werbefunktionen mit der Datenschutzerklärung abgleichen. Nur die automatische Messung ausgehender Klicks wurde ausgeschaltet. Die anderen optimierten Analysen bleiben aktiv.
- Die Website lädt nach Zustimmung einmal den Google-Tag-Manager-Container `GTM-58RTZ2XJ` für den Webstream `G-W6N1Q17065`. Keine weiteren Tracking-Skripte oder separaten HTML-Updates hinzufügen.

## Installation

Im vorhandenen Git-Projekt mit Docker Compose v2 ausführen. Die Befehle setzen einen sauberen Arbeitsstand voraus.

```bash
git fetch origin
git switch codex/analytics-chatgpt
git pull --ff-only origin codex/analytics-chatgpt
docker compose up -d --build website
docker compose ps
```

Der Container verwendet den fertigen Ordner `dist-production/`. Keinen neuen WordPress-Export erzeugen, da der ältere Exporter auf diesem Serverzweig die ergänzten Dateien überschreiben würde. Der größere Website-Entwurf enthält die weiterentwickelten Build-Skripte und wird separat gepflegt.

## Nach dem Start

1. Bei Bedarf den HTML-Cache leeren. Unter beiden Adressen muss jeweils genau ein Treffer erscheinen.

   ```bash
   curl -fsSL https://www.phinix.media/ | grep -c 'name="business-profile-verification"'
   curl -fsSL https://phinix.media/ | grep -c 'name="business-profile-verification"'
   ```

2. Die Website in einem privaten Browserfenster öffnen. Vor Zustimmung und nach Ablehnung darf kein Google-Tag laden. Im Footer über „Statistik“ zustimmen, eine weitere Seite öffnen und in Analytics unter „Berichte → Echtzeit“ nach `page_view` suchen.
3. Einen Kontaktlink anklicken. Zum Prüfen reicht der Klick. Unter `contact_click` enthält `method` den Wert `phone`, `email` oder `whatsapp`. Danach „Statistik → Widerrufen“ prüfen.
4. Kevin kann im bestehenden ChatGPT Business Hub die Domain bestätigen.
