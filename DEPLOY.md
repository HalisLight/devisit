# devisit.de auf Hostinger einrichten

Die Website ist ein schlankes PHP-CMS (PHP 8.1+, keine Abhängigkeiten, kein Build).
Die `.htaccess` im Hauptordner leitet jede Anfrage nach `public/`: Code, Datenbank,
`.env` und `storage/` sind von außen nie erreichbar.

## Updates (aktuelle Einrichtung)

`public_html` auf Hostinger ist ein Git-Checkout von `main`. `.env` und
`database/devisit.sqlite` liegen dort, sind aber von Git ausgenommen und bleiben bei Updates erhalten.

```
git push origin main
ssh devisit 'cd domains/<website>/public_html && git pull --ff-only'
```

SSH-Zugang: Schlüssel `~/.ssh/devisit_hostinger`, Alias `devisit` in `~/.ssh/config`
(Port 65002). Hostinger: hPanel → Erweitert → SSH-Zugang → SSH keys.

## 1. Dateien auf den Server (Ersteinrichtung)

**Mit Git (empfohlen):** hPanel → Websites → Erweitert → **Git**

- Repository: `https://github.com/HalisLight/devisit.git`
- Branch: `main`
- Verzeichnis: leer lassen (→ `public_html`)

Später aktualisieren: auf `main` pushen und in hPanel „Deploy" klicken
(oder den Auto-Deploy-Webhook aktivieren).

**Ohne Git:** ZIP im Dateimanager nach `public_html` hochladen und entpacken.

## 2. Datenbank

hPanel → **Datenbanken → MySQL** → neue Datenbank und Benutzer anlegen.
(SQLite geht auch: dann bleibt `DB_DRIVER=sqlite`, Schritt 2 entfällt.)

## 3. `.env` anlegen

Im Dateimanager `config/.env.example` nach `.env` (Hauptordner) kopieren und anpassen:

```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://www.devisit.de        # genau so, ohne Schrägstrich am Ende
APP_KEY=<langer Zufallswert>

DB_DRIVER=mysql
DB_HOST=localhost
DB_NAME=<aus Schritt 2>
DB_USER=<aus Schritt 2>
DB_PASSWORD=<aus Schritt 2>
```

Solange die Domain noch nicht umgezogen ist, bei `APP_URL` die temporäre
Hostinger-Adresse eintragen und nach dem Umzug auf `https://www.devisit.de` ändern.

## 4. Einrichten (hPanel → Erweitert → SSH, oder über das Terminal)

```
cd domains/<domain>/public_html
php database/install.php                 # Tabellen anlegen
php database/seed_devisit.php            # Seiten Start, Leistungen, Unternehmen, Kontakt, Impressum, Datenschutz, Aktuelles
php database/create_admin.php "Name" "email@devisit.de" "<sicheres Passwort>"
```

Danach: Website unter `/`, Admin unter `/admin/login`.

`seed_devisit.php` lässt bestehende Seiten in Ruhe. `--force` setzt die Seiten auf
den Stand aus `database/seed/*.html` zurück (Änderungen im Admin gehen dabei verloren).

## 5. Beiträge (Aktuelles)

- Admin → Posts → neuen Beitrag anlegen. Die drei neuesten erscheinen automatisch
  im Abschnitt „Aktuelles" auf der Startseite, alle unter `/aktuelles`.
- In den Menüpunkt holen: Admin → Settings → Main menu → bei `aktuelles` ein
  Label eintragen (z. B. „Aktuelles").

## 6. Redaktions-Assistent (Telegram-Bot, Studio-App) – später

Der Assistent ist eingebaut, aber **aus**, solange keine Zugangsdaten hinterlegt sind.
Zum Einschalten:

1. Bei Telegram mit @BotFather einen Bot anlegen → Token.
2. Datei **außerhalb** von `public_html` anlegen, z. B. `~/devisit-assistant/secrets.env`:
   ```
   OPENAI_API_KEY=...
   NHIEM_TELEGRAM_BOT_TOKEN=...
   NHIEM_TELEGRAM_WEBHOOK_SECRET=<Zufallswert>
   ```
3. In `.env`: `ASSISTANT_SECRETS=/home/<user>/devisit-assistant/secrets.env`
4. `php database/install_assistant.php` (Tabellen, Webhook, Wochen-Cronjob-Hinweis).
5. Im Bot `/studio` senden → Link zur Studio-App (als App auf dem Handy installierbar).

## 7. Domain und DNS (Microsoft 365 behalten!)

Beim Umzug von tux4web zu Hostinger **alle Mail-Einträge übernehmen**, sonst kommt
keine E-Mail mehr an. Nur die Website-Einträge (A / www) zeigen auf Hostinger.

| Typ   | Name                     | Wert                                                      | Prio |
|-------|--------------------------|-----------------------------------------------------------|------|
| A     | @                        | IP von Hostinger (hPanel → DNS)                           |      |
| CNAME | www                      | devisit.de (oder A auf dieselbe IP)                       |      |
| MX    | @                        | devisit-de.mail.protection.outlook.com                    | 0    |
| TXT   | @                        | `v=spf1 ip4:195.253.4.136/29 include:spf.protection.outlook.com -all` | |
| CNAME | autodiscover             | autodiscover.outlook.com                                  |      |
| CNAME | enterpriseregistration   | enterpriseregistration.windows.net                        |      |
| CNAME | enterpriseenrollment     | enterpriseenrollment-s.manage.microsoft.com               |      |

- Den `ip4:195.253.4.136/29`-Teil im SPF nur behalten, wenn von dort (z. B. ein Kopierer
  oder ein altes Mailsystem) noch E-Mails verschickt werden; sonst weglassen.
- Hostinger-eigene MX- oder SPF-Einträge, die beim Anlegen der Domain automatisch
  entstehen, **löschen**.
- Empfehlung: im Microsoft-365-Admin DKIM aktivieren (zwei CNAMEs `selector1._domainkey`
  und `selector2._domainkey`) und einen `_dmarc`-TXT anlegen.

## Sicherung

`php database/backup.php` erzeugt eine Sicherung in `database/backups/`.
