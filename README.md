# Portfolio Thomas Häder

> IM5 Ateliersemester · FHGR Multimedia Production · HS26
> Live: **https://thomas.haeder.asolucim.myhostpoint.ch**

## Projektidee

Eine persönliche Portfolio-Website für meine Arbeit als Moderator, Podcast-Produzent und Filmer. Die Projekte werden nicht fix ins HTML geschrieben, sondern aus einer Datenbank geladen und über einen eigenen, geschützten Admin-Bereich gepflegt.

**Fragestellung:** Wie präsentiere ich ein breites, medienübergreifendes Portfolio so, dass Besuchende schnell finden, was sie interessiert – und ich die Inhalte selbst einfach aktuell halten kann?

## Gestaltungskonzept: «Der Gastgeber, hörbar»

Ich habe lange als Butler und Sommelier gearbeitet, heute moderiere und produziere ich. Der rote Faden ist das Empfangen und Führen von Menschen. Die Seite übersetzt das so:

- **Stimme statt Effekt:** Ein eigener Audio-Player (Web Audio API) zeigt die Wellenform aus der echten Aufnahme und liest das Transkript synchron mit. Nichts startet automatisch.
- **Typografie:** Serif mit Kursive für die poetische Seite, Mono für Studio-Metadaten (Formate, Timecodes).
- **Farbe:** heller Leinengrund, Tinte, ein einziger Akzent in Rotwein.
- **Bewegung:** nur Einblenden beim ersten Erscheinen, max. 400 ms; `prefers-reduced-motion` schaltet sie ab.
- **Projekte:** Auftrag, Rolle und eine poetische Zeile als «Abgang» wie bei einer Degustationsnotiz.

## Features (geplant)

- [x] Startseite mit Hero und Projekten aus der Datenbank (`api/projects.php`)
- [x] Projektübersicht mit Filter nach Kategorie (JS, ohne Neuladen)
- [x] Projekt-Detailseiten mit eingebetteten Medien (YouTube/Vimeo/Spotify via oEmbed-API)
- [x] Kontaktformular mit Validierung, Speicherung in DB und Mail-Benachrichtigung
- [x] Admin-Bereich mit Login: Projekte erstellen, bearbeiten, löschen (CRUD), Bild-Upload, Nachrichten lesen
- [ ] Responsive Design, Barrierefreiheit (Kontraste, Tastaturbedienung) – noch zu prüfen

## Technologien

| Bereich   | Technologie                         |
|-----------|-------------------------------------|
| Frontend  | HTML, CSS, JavaScript (fetch API)   |
| Backend   | PHP 8 (PDO, Sessions)               |
| Datenbank | MySQL/MariaDB (Hostpoint)           |
| API       | oEmbed (YouTube / Vimeo / Spotify)  |
| Deploy    | GitHub Actions → FTPS → Hostpoint   |

## Struktur

```
.github/workflows/deploy.yml   Automatischer Deploy bei Push auf main
db/schema.sql                  Datenbankschema
db/seed.sql                    Startinhalte (aus den Texten der Startseite)
db/migration-001.sql           Tabelle oembed_cache nachträglich (falls schema.sql schon importiert war)
tests/                         Rauchtest und lokale SQLite-Testdatenbank (siehe tests/README.md)
docs/                          Projektplan, Screenshots, Reflexion
public/                        Alles, was auf den Server kommt
  ├─ index.html
  ├─ assets/ (css, js, img)
  ├─ projekt.php               Detailseite (Projekt aus DB, Medium per oEmbed)
  ├─ includes/                 config.example.php, db.php, helpers.php, layout.php, admin.php
  ├─ admin/                    Geschützter Admin-Bereich (login, index, edit, setup)
  ├─ api/projects.php          JSON-Endpunkt für die Projektliste
  └─ uploads/                  Bilder (nicht im Repo)
```

## Setup

1. Repo klonen
2. `public/includes/config.example.php` kopieren → `config.php`, Zugangsdaten eintragen
3. `db/schema.sql` in phpMyAdmin (Hostpoint) importieren. War das Schema schon importiert: stattdessen `db/migration-001.sql` ausführen
4. Startinhalte: `db/seed.sql` importieren (optional, danach alles im Admin pflegen)
5. In `config.php` ein `SETUP_TOKEN` setzen (langer Zufallstext), `config.php` einmalig per FTP hochladen (wird vom Deploy ausgeschlossen)
6. `/admin/setup.php` aufrufen, ersten Benutzer anlegen, danach `SETUP_TOKEN` wieder aus `config.php` löschen
7. GitHub Secrets setzen: `FTP_SERVER`, `FTP_USERNAME`, `FTP_PASSWORD`, `FTP_SERVER_DIR`
8. Push auf `main` → Seite wird automatisch deployed

`public/uploads/` und `public/includes/config.php` bleiben auf dem Server und werden vom Deploy nicht überschrieben.

## Sicherheit

- Passwörter nur als `password_hash()`, Anmeldung mit Bremse gegen Passwort-Raten
- Alle Admin-Formulare mit CSRF-Token, Löschen nur per POST
- Ausgaben aus der Datenbank werden mit `htmlspecialchars` escaped, Datenbankzugriffe nur mit Prepared Statements
- Bild-Upload: Typ per `getimagesize` geprüft (JPG/PNG/WebP), zufälliger Dateiname, Skriptausführung im Upload-Ordner gesperrt
- Medien: verwendet wird nur eine feste Einbettungs-Adresse von YouTube, Vimeo oder Spotify, nie fremdes HTML

## Screenshots

_Folgen im Laufe des Projekts (`docs/screenshots/`)._

## Learnings

_Wird laufend ergänzt._

## Schwierigkeiten

_Wird laufend ergänzt._

## Ressourcen

- [PHP PDO Dokumentation](https://www.php.net/manual/de/book.pdo.php)
- [MDN Web Docs](https://developer.mozilla.org/de/)
- [FTP-Deploy-Action](https://github.com/SamKirkland/FTP-Deploy-Action)
- [oEmbed](https://oembed.com/)
