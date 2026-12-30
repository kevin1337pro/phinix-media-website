# Google-Rezensionen für PHINIX.MEDIA

Der Browser ruft nur `/api/google-reviews` auf der eigenen Website ab. Der interne Dienst fragt bei Bedarf [Google Business Profile](https://developers.google.com/my-business/reference/rest/v4/accounts.locations.reviews/list) ab. Er übernimmt Googles Gesamtnote, Anzahl und bis zu zehn zuletzt erstellte oder bearbeitete Rezensionen. Ein Ergebnis bleibt höchstens fünf Minuten im Arbeitsspeicher. Danach prüft der nächste Abruf den Stand neu. Änderungen erscheinen, sobald Google sie in der API ausliefert und ein erneuter Abruf stattfindet. Das ist kein Echtzeit-Push.

## Einmalig mit dem eigenen Profil verbinden

1. Im [Google-Cloud-Projekt](https://console.cloud.google.com/) von PHINIX.MEDIA den [Zugriff auf die Business Profile APIs](https://developers.google.com/my-business/content/prereqs) prüfen und ggf. beantragen. Google verlangt ein bestätigtes, seit mindestens 60 Tagen aktives Profil mit eingetragener Website. Nach der Freigabe [die zugehörigen APIs aktivieren](https://developers.google.com/my-business/content/basic-setup).
2. In Google Auth Platform die Einwilligung einrichten und einen [OAuth-Client für eine Desktop-App](https://developers.google.com/identity/protocols/oauth2/native-app) erstellen. Die JSON-Datei **außerhalb des Projekts** sicher speichern. Bei externen Apps im Status „Testing“ [verfällt das Refresh-Token nach sieben Tagen](https://developers.google.com/identity/protocols/oauth2#expiration). Für den Dauerbetrieb die App passend zur eigenen Organisation einrichten und ggf. zur Produktion freigeben.
3. Auf dem eigenen Mac mit Python 3.9 oder neuer im Projektordner ausführen. Den Dateinamen durch den tatsächlichen Download ersetzen.

   ```sh
   python3 docker/reviews/setup_google.py ~/Downloads/client_secret_beispiel.json
   ```

   Im Browser das Inhaber- oder Verwaltungskonto von PHINIX.MEDIA auswählen. Google verlangt den weitreichenden Zugriff `business.manage`. Der Dienst liest nur Bewertungen. Das Hilfsprogramm prüft anhand der Maps-Place-ID den richtigen Standort und testet den Lesezugriff. Es schreibt fünf Einstellungen nach `~/.phinix-google-reviews.env` mit Dateirechten `0600`. Bei einer erneuten Einrichtung vorher die alte Datei sicher verschieben.
4. Die erzeugte Datei verschlüsselt, z. B. per SFTP über eine geprüfte SSH-Verbindung, in das private Home-Verzeichnis des Serverbetreibers übertragen. Auf dem Server die fünf `PHINIX_GBP_`-Zeilen in der bestehenden `.env` neben `docker-compose.yml` ergänzen oder ersetzen. Übrige Einstellungen beibehalten. Zugriffsrechte der `.env` mit `chmod 600 .env` einschränken und die Transferkopie anschließend entfernen. **OAuth-Datei und Token niemals in Website, Git, Chat oder Protokolle übernehmen.** Auch die Ausgabe von `docker compose config` kann Geheimnisse enthalten.
5. Im Server-Projektordner beide Dienste aktualisieren und die öffentliche Route prüfen.

   ```sh
   docker compose up -d --build
   curl -sS -o /dev/null -w '%{http_code}\n' https://phinix.media/api/google-reviews
   ```

| HTTP | Bedeutung |
| --- | --- |
| 200 | Google-Zugriff aktiv. Auf der Startseite Aktualisierungszeit und Rezensionen prüfen. |
| 204 | Keine Zugangsdaten gesetzt. Die statischen Auszüge bleiben sichtbar. |
| 503 | Unvollständige Einstellungen oder Fehler bei Google. Nach einer Minute erneut prüfen, dann ggf. Freigabe, Profilrechte und Token kontrollieren. |

Um die Verbindung zu beenden, den Zugriff im Google-Konto widerrufen, die fünf Einträge aus der Serverkonfiguration entfernen und `docker compose up -d` erneut ausführen. [Nutzungsregeln für Business Profile](https://developers.google.com/my-business/content/policies) beachten. Nur für das eigene Unternehmensprofil einsetzen.

## Lokale Tests

`python3 -B -m unittest discover -s docker/reviews -v` prüft ohne Google-Zugriff u. a. den lokalen OAuth-Rücksprung, den Profilabgleich, die Antwortfelder, das Zeitintervall und das Verhalten bei Ausfällen.
