# DeVisIT – Website

Website der DeVisIT Consulting & Solutions GmbH (devisit.de): schlankes PHP-CMS
ohne Abhängigkeiten, Seiten aus Inhaltsblöcken, Beiträge unter „Aktuelles" mit
internen Verlinkungen, Admin-Bereich und ein Redaktions-Assistent
(Telegram-Bot + Studio-App, standardmäßig ausgeschaltet).

## Lokal starten

```
cp config/.env.example .env          # APP_URL=http://localhost:8080
php database/install.php
php database/seed_devisit.php
php database/create_admin.php "Admin" "admin@devisit.local" "<passwort>"
php -S localhost:8080 -t public public/router.php
```

- Website: http://localhost:8080
- Admin: http://localhost:8080/admin/login

## Aufbau

| Ordner | Inhalt |
|---|---|
| `public/` | Einstiegspunkt `index.php`, CSS/JS/Bilder, Uploads |
| `app/` | Kern (Router, Models, Controller, SEO, Blöcke, Assistent) |
| `admin/` | Admin-Bereich |
| `templates/` | Seitenvorlagen, Blöcke, Beiträge, Studio |
| `database/` | Schema, Installation, `seed/` (Design-Quelle der Seiten) |
| `routes/` | URL-Routen |

Die Seiten behalten die alten Adressen (`/leistungen.html` usw.); Beiträge liegen
unter `/aktuelles/<slug>`, Autoren unter `/autoren/<slug>`.

Deployment auf Hostinger, DNS und Assistent: siehe [DEPLOY.md](DEPLOY.md).
