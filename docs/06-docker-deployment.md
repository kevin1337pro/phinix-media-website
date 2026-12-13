# PHINIX.MEDIA mit Docker ausliefern

Der Container liefert ausschließlich den geprüften statischen Produktions-Export aus `dist-production/` aus. WordPress, PHP und eine Datenbank werden auf dem Zielserver nicht benötigt. Formulare oder andere dynamische WordPress-Funktionen sind in diesem Export nicht enthalten.

Der getrennte Ordner `dist/` bleibt die private Sites-Vorschau und enthält absichtlich `noindex` sowie ein sperrendes `robots.txt`. Das Dockerfile kann diesen Vorschauordner nicht versehentlich ausliefern.

## Benötigte Dateien

Am einfachsten klont der Server das öffentliche Repository. Beim Versand als Ordner müssen mindestens diese Dateien enthalten sein:

- `Dockerfile`
- `docker-compose.yml`
- `.dockerignore`
- der vollständige Ordner `docker/` mit Nginx-Konfiguration und Statistikmodul
- der vollständige Ordner `dist-production/`

## Start auf dem Server

Voraussetzung sind Docker Engine und Docker Compose v2. Der geprüfte Ordner `dist-production/` ist bereits im Repository enthalten; auf dem Server ist deshalb weder Node.js noch WordPress nötig.

```bash
cp .env.example .env
docker compose config
docker compose build --pull
docker compose up -d
docker compose ps
```

Soll der statische Stand später aus einem geänderten Theme neu erzeugt werden, muss vorher lokal der WordPress Playground laufen. Der Produktions-Export wird anschließend bewusst getrennt erstellt und geprüft:

```bash
PHINIX_PREVIEW_ORIGIN=http://127.0.0.1:9402 python3 scripts/export-preview.py --production
python3 scripts/check-seo.py --static-production
```

Vor dem Build lässt sich die Indexierungsfreigabe kontrollieren:

```bash
python3 scripts/check-seo.py --static-production
grep -R "noindex" dist-production --include='*.html' || true
cat dist-production/robots.txt
```

Nur `dist-production/404.html` darf dabei `noindex` enthalten. `robots.txt` muss Crawler zulassen und auf `https://www.phinix.media/sitemap.xml` verweisen.

Die Standardkonfiguration bindet den Container an `127.0.0.1:8080`. Ein vorhandener Nginx-, Caddy- oder Traefik-Reverse-Proxy kann die Domain mit TLS dorthin weiterleiten. Für einen bewusst direkt erreichbaren Port kann in `.env` `PHINIX_BIND=0.0.0.0` gesetzt werden; TLS sollte trotzdem am Reverse Proxy enden.

## ChatGPT-Unternehmensprofil

Die öffentliche Startseite enthält den Verifizierungs-Tag für phinix.media. Beim erneuten Produktions-Export übernimmt das Skript den Eintrag aus der bisherigen `dist-production/index.html`. Für eine neue Verifizierung kann beim Export `PHINIX_BUSINESS_PROFILE_VERIFICATION` auf den neuen Inhalt des Attributs `content` gesetzt werden. Ein ausdrücklich leerer Wert entfernt den Tag. Die private Vorschau erhält keinen Verifizierungseintrag.

## Google Analytics 4 optional einrichten

Für PHINIX.MEDIA ist der Webstream **Meine Website Phinix** bereits eingerichtet. Für den neuen Website-Entwurf diese beiden öffentlichen Kennungen in die auf dem Server vorhandene `.env` übernehmen und das Image gemäß dem Abschnitt „Auf dem Server aktivieren“ neu bauen.

```dotenv
PHINIX_GA4_ID=G-W6N1Q17065
PHINIX_GTM_ID=GTM-58RTZ2XJ
```

Der separate [Serverstand für die bisherige Website](https://github.com/kevin1337pro/phinix-media-website/tree/codex/analytics-chatgpt) enthält bereits alle fertigen Statistikdateien. Seine HTML-Dateien gehören ausschließlich zu diesem älteren Stand. Für den neuen Entwurf die Quelldateien des aktuellen Branches verwenden.

Ohne Mess-ID bleibt die öffentliche Website unverändert. Die private Vorschau und das WordPress-Theme enthalten kein Tracking. Erst der Docker-Build mit Mess-ID ergänzt im öffentlichen Export die Statistik-Auswahl, den Widerruf im Footer und die passenden Hinweise unter [Datenschutz](https://www.phinix.media/datenschutz/#statistik). Die Quelldateien in `dist-production/` bleiben dabei unverändert.

### Nur bei einer Neueinrichtung des Google-Kontos

1. Im eigenen Firmenkonto [Google Analytics öffnen](https://analytics.google.com/) und **Messung starten** wählen. Das Konto **PHINIX.MEDIA** und die Property **PHINIX.MEDIA Website** mit deutscher Zeitzone und EUR anlegen. Optionale Datenfreigaben ausgeschaltet lassen.
2. Branche und Unternehmensgröße auswählen. Als Ziel passt **Lead-Generierung messen**. Die Nutzungsbedingungen und den Zusatz zur Datenverarbeitung als Verantwortlicher prüfen und abschließen. [Google erklärt die Kontoeinrichtung](https://support.google.com/analytics/answer/14183469?hl=de).
3. **Web** wählen, HTTPS und `www.phinix.media` eintragen und den Stream **PHINIX.MEDIA Web** nennen. Den Stream erstellen. Über **Optimierte Analysen → Einstellungen** nur **Klicks auf externe Links** ausschalten und speichern, damit automatische Klickereignisse keine vollständigen WhatsApp-Links mitsamt Telefonnummer oder Nachricht erfassen. Die übrigen Messarten eingeschaltet lassen. Den Google-Code nicht zusätzlich direkt einfügen.
4. Über **Verwaltung → Datenstreams → PHINIX.MEDIA Web** die [Mess-ID](https://support.google.com/analytics/answer/12270356?hl=de) mit dem Präfix `G-` kopieren. Keine API-Schlüssel, Zugangsdaten oder Bestätigungscodes eintragen.
5. In der Verwaltung unter **Datenaufbewahrung** die [Speicherdauer](https://support.google.com/analytics/answer/7667196?hl=de) für Nutzer- und Ereignisdaten auf **2 Monate** stellen. **Bei neuer Aktivität zurücksetzen** deaktivieren. Google-Signale, Werbefunktionen und die Erhebung von Nutzerdaten für Werbezwecke ausgeschaltet lassen. Vor Freigabe den Text in `docker/analytics/privacy.html` mit der tatsächlichen Konfiguration, den Verträgen und den Datenübermittlungen abgleichen.

### Auf dem Server aktivieren

In der vorhandenen `.env` die Zeile `PHINIX_GA4_ID=` um die öffentliche Mess-ID ergänzen. Falls im selben Stream unter **Tag-Anleitung ansehen → Manuell installieren** eine zugehörige Container-ID angegeben wird, diese unter `PHINIX_GTM_ID=` eintragen. Das Google-Tag startet nach Einwilligung genau einmal. Im Container dürfen nur die in der Einwilligung beschriebenen Statistik-Tags feuern. Vor jeder Ergänzung die Einwilligung und den Datenschutztext prüfen. Bestehende Port- und Proxy-Einstellungen beibehalten. Die Einstellung wird beim Bau des Images gelesen. Ein Neustart allein übernimmt sie nicht.

```bash
docker compose up -d --build
docker compose ps
```

Zum Abschalten beide Felder wieder leeren und erneut bauen. Eine falsche Mess-ID mit ungültigem Format und eine nicht mehr zur Vorlage passende Datenschutzseite brechen den Bau ab. Eine syntaktisch korrekte, aber fremde ID kann nur der Abgleich mit dem richtigen Google-Konto ausschließen.

### Messung kontrollieren und auswerten

1. In einem neuen privaten Fenster die öffentliche Website öffnen. Im Netzwerkprotokoll prüfen, dass vor Zustimmung und nach Ablehnung keine Anfragen an Google Analytics oder Google Tag Manager abgehen. Unter **Statistik** anschließend zustimmen.
2. Eine Leistung aufrufen und einen Kontaktlink anklicken. Zum Prüfen reicht der Klick. Eine Nachricht muss nicht abgeschickt werden. In [Berichte → Echtzeit](https://support.google.com/analytics/answer/9271392?hl=de) nach `page_view` und `contact_click` suchen. Ein Klick zeigt Interesse an einer Kontaktaufnahme, keinen bestätigten Auftrag.
3. Um die Kanäle in Berichten zu trennen, unter **Verwaltung → Benutzerdefinierte Definitionen** die [ereignisbezogene Dimension](https://support.google.com/analytics/answer/14239696?hl=de) **Kontaktweg** mit dem Ereignisparameter `method` anlegen. Die Werte sind `phone`, `email` und `whatsapp`. In der explorativen Datenanalyse die Zeilen **Seitenpfad** und **Kontaktweg**, den Wert **Ereignisanzahl** und den Filter **Ereignisname = contact_click** verwenden. Berichte enthalten nur erfasste Besuche. URL-Parameter und Sprungmarken werden aus der übergebenen Seitenadresse entfernt.
4. Unter **Statistik → Widerrufen** die Wahl zurücknehmen und eine weitere Seite öffnen. Die Statistik-Cookies sollen gelöscht sein und keine neuen Messungen erfolgen. Die Entscheidung gilt im jeweiligen Browser auf der jeweiligen Domain bis zu 180 Tage. Ohne verfügbaren lokalen Speicher gilt sie nur für die aktuelle Seite.

Die lokalen Tests mit `node scripts/test-analytics.mjs` simulieren die Google-Schnittstelle und senden keine Daten an Google. Sie ersetzen die Prüfung der veröffentlichten Website nicht.

## Prüfung

```bash
curl -I http://127.0.0.1:8080/healthz
curl -I http://127.0.0.1:8080/
curl -I http://127.0.0.1:8080/branding/
curl -I http://127.0.0.1:8080/nicht-vorhanden
```

Erwartet werden `204` für `/healthz`, `200` für die Start- und Leistungsseite sowie `404` mit dem gestalteten Fehlerdokument für den unbekannten Pfad.

## Aktualisierung

```bash
git pull --ff-only
docker compose build --pull
docker compose up -d
docker image prune -f
```

Der Container läuft ohne Root-Rechte, besitzt keine Linux-Capabilities, nutzt ein schreibgeschütztes Dateisystem und schreibt nur in ein kleines temporäres RAM-Dateisystem. Bilder, Fonts, CSS und JavaScript erhalten lange Browser-Caches; HTML wird bei jedem Aufruf neu validiert. Gzip ist für Textdateien aktiv.

