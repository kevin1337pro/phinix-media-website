# PHINIX.MEDIA auf dem bestehenden Server aktualisieren

Alle Änderungen sind in `main` enthalten. Das Docker-Image liefert die 39 aktuellen Inhaltsseiten mit dem Statistikdialog und dem hinterlegten Verifizierungs-Tag aus. Die bisherige Gladbeck-Adresse leitet dauerhaft auf `/digital-signage/` weiter. Das alte ZIP und die einzelnen Entwicklungsbranches werden nicht mehr benötigt.

## Vor dem Start

- Im vorhandenen Projektordner mit `git status --short` auf lokale Änderungen prüfen. Die bestehende `.env` und die Port- und Proxy-Einstellungen beibehalten. Die öffentlichen Analytics-Kennungen sind im Build enthalten. Falls bereits ein Eintrag `PHINIX_GA4_ID=` ohne Wert existiert, bleibt die Statistik abgeschaltet. Für die Standardeinstellungen beide Analytics-Einträge auskommentieren. Bei eigenen Änderungen diese zuerst sichern und abgleichen.
- In Analytics die Datenaufbewahrung von zwei Monaten, das ausgeschaltete Zurücksetzen bei neuer Aktivität und die deaktivierten Werbefunktionen mit der Datenschutzerklärung abgleichen. Nur die automatische Messung ausgehender Klicks wurde ausgeschaltet. Die anderen optimierten Analysen bleiben aktiv.
- Die Website lädt nach Zustimmung einmal den Google-Tag-Manager-Container `GTM-58RTZ2XJ` für den Webstream `G-W6N1Q17065`. Keine weiteren Tracking-Skripte oder separaten HTML-Updates hinzufügen.

## Installation

Im vorhandenen Git-Projekt mit Docker Compose v2 ausführen. Die Befehle setzen einen sauberen Arbeitsstand voraus.

```bash
git fetch origin
git switch main
git pull --ff-only origin main
docker compose up -d --build
docker compose ps
```

Docker ergänzt beim Build die Einwilligungsoberfläche und die Datenschutzinformationen. Dazu werden die aktuellen Seiten aus `dist-production/` genutzt. Auf dem Server sind weder ein WordPress-Export noch das Kopieren einzelner HTML-Dateien erforderlich. Weitere Hinweise zu [Installation und Konfiguration](06-docker-deployment.md).

## Nach dem Start

1. Bei Bedarf den HTML-Cache leeren. Unter beiden Adressen muss jeweils genau ein Treffer erscheinen.

   ```bash
   curl -fsSL https://www.phinix.media/ | grep -c 'name="business-profile-verification"'
   curl -fsSL https://phinix.media/ | grep -c 'name="business-profile-verification"'
   ```

2. Die Website in einem privaten Browserfenster öffnen. Vor Zustimmung und nach Ablehnung darf kein Google-Tag laden. Im Footer über „Statistik“ zustimmen, eine weitere Seite öffnen und in Analytics unter „Berichte → Echtzeit“ nach `page_view` suchen.
3. Einen Kontaktlink anklicken. Zum Prüfen reicht der Klick. Unter `contact_click` enthält `method` den Wert `phone`, `email` oder `whatsapp`. Danach „Statistik → Widerrufen“ prüfen.
4. Für eine offene Domainprüfung nur den zum aktuellen Entwurf im Business Hub passenden Tag verwenden. Die obige Prüfung zählt die Tags und vergleicht keine Werte.
5. Die frühere Adresse `/digitale-aussenwerbung-gladbeck-phinix-screens/` muss mit Status 301 auf `/digital-signage/` weiterleiten. Den neuen Ratgeber unter `/echo-3-meshes-iphone-3d-scan/` direkt aufrufen.
6. Unter `/#bewertungen` den Slider und „Bewertung schreiben“ prüfen. Bis zur Google-Freigabe bleibt der datierte Stand sichtbar. Auf `/#kontakt` müssen Janines Porträt und im Footer ihre fünf persönlichen Links zu sehen sein.
7. Über das Hauptmenü „NFC-Aufsteller“ öffnen. Unter `/nfc-aufsteller/#instagram` das Anfragefenster mit dem vorausgewählten Instagram-Ziel testen. Die Links im Beitrag `/nfc-google-bewertungen/` führen ebenfalls in den Katalog.

## Nach der Freigabe durch Google

Die [Anleitung für den Bewertungsdienst](../docker/reviews/README.md) beschreibt die einmalige Anmeldung mit dem Inhaberkonto und die fünf Servereinstellungen. Danach beide Container aktualisieren. Der Status von `https://www.phinix.media/api/google-reviews` wechselt von 204 auf 200. Der Browser zeigt den Google-Stand mit dem Abrufdatum. Eine Änderung der Website oder ein neues Deployment pro Rezension entfällt.
