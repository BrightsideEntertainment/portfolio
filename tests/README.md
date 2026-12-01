# Tests

Es gibt keine MySQL-Datenbank auf dem Entwicklungsrechner, deshalb laufen die Tests gegen eine lokale
SQLite-Datenbank, die aus `db/schema.sql` und `db/seed.sql` erzeugt wird. Auf Hostpoint läuft MySQL/MariaDB.

```bash
# 1. Kopie der Seite mit Test-Konfiguration anlegen
mkdir /tmp/site && cp -r public/. /tmp/site/
python3 tests/setup_sqlite.py /tmp/portfolio-test.db
printf "<?php\ndefine('DB_DSN', 'sqlite:/tmp/portfolio-test.db');\ndefine('CONTACT_MAIL', 'test@example.com');\ndefine('SETUP_TOKEN', 'test-setup-token-0123456789');\n" > /tmp/site/includes/config.php

# 2. Server starten und Rauchtest ausführen
(cd /tmp/site && php -S 127.0.0.1:8099 &)
tests/smoke.sh http://127.0.0.1:8099
```

Der Rauchtest deckt ab: Detailseiten und 404, Zugriffsschutz des Admins, Einrichtung, Anmeldung, CSRF,
Anlegen/Ändern/Löschen mit Bild-Upload, abgelehnte Uploads, Kontaktformular bis in den Admin.

Der Test geht von einer frisch erzeugten Datenbank aus: vor jedem Lauf `tests/setup_sqlite.py` neu ausführen.
`DB_DSN` existiert nur für diese Tests; im Normalbetrieb wird sie nicht gesetzt.
