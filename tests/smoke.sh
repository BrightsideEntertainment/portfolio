#!/usr/bin/env bash
# Rauchtest gegen einen lokal laufenden Testserver (siehe tests/README.md).
# Aufruf: tests/smoke.sh http://127.0.0.1:8099
set -u
BASE="${1:-http://127.0.0.1:8099}"
JAR="$(mktemp)"
fail=0
ok()   { echo "  ok   $1"; }
bad()  { echo "  FAIL $1"; fail=1; }
check() { # check "Beschreibung" "erwartet" "tatsächlich"
  if [ "$2" = "$3" ]; then ok "$1"; else bad "$1 (erwartet '$2', erhalten '$3')"; fi
}
code() { curl -s -o /dev/null -w '%{http_code}' "$@"; }
token() { curl -s -b "$JAR" -c "$JAR" "$1" | grep -o 'name="csrf" value="[a-f0-9]*"' | head -1 | sed 's/.*value="//;s/"//'; }

echo "Öffentlich"
check "Detailseite Kadermeeting"            200 "$(code "$BASE/projekt.php?slug=kadermeeting")"
check "Unbekannter Slug"                    404 "$(code "$BASE/projekt.php?slug=gibt-es-nicht")"
check "Ungültiger Slug (Pfadtrick)"         404 "$(code "$BASE/projekt.php?slug=../config")"
check "Detailseite enthält Spotify-iframe"  1   "$(curl -s "$BASE/projekt.php?slug=kadermeeting" | grep -c 'open.spotify.com/embed/show/')"
check "Detailseite ohne Medium: kein iframe" 0  "$(curl -s "$BASE/projekt.php?slug=swiss-pga-reels" | grep -c '<iframe')"

echo "Admin ohne Login"
check "index.php leitet zum Login"          302 "$(code "$BASE/admin/index.php")"
check "edit.php leitet zum Login"           302 "$(code "$BASE/admin/edit.php")"
check "POST ohne Login (Löschen)"           302 "$(code -X POST -d 'action=delete_project&id=1' "$BASE/admin/index.php")"
check "Projekt 1 existiert weiterhin"       200 "$(code "$BASE/projekt.php?slug=kadermeeting")"

echo "Einrichtung und Login"
T=$(token "$BASE/admin/setup.php")
check "Setup: falsches Token"               1 "$(curl -s -b "$JAR" -c "$JAR" -d "csrf=$T&token=falsch&username=thomas&password=ein-sehr-langes-passwort&password2=ein-sehr-langes-passwort" "$BASE/admin/setup.php" | grep -c 'Setup-Token stimmt nicht')"
check "Setup: Passwort zu kurz"             1 "$(curl -s -b "$JAR" -c "$JAR" -d "csrf=$T&token=test-setup-token-0123456789&username=thomas&password=kurz&password2=kurz" "$BASE/admin/setup.php" | grep -c 'braucht mindestens')"
check "Setup: ohne CSRF"                    1 "$(curl -s -b "$JAR" -c "$JAR" -d "token=test-setup-token-0123456789&username=thomas&password=ein-sehr-langes-passwort&password2=ein-sehr-langes-passwort" "$BASE/admin/setup.php" | grep -c 'zu lange offen')"
check "Setup: Benutzer anlegen"             1 "$(curl -s -b "$JAR" -c "$JAR" -d "csrf=$T&token=test-setup-token-0123456789&username=thomas&password=ein-sehr-langes-passwort&password2=ein-sehr-langes-passwort" "$BASE/admin/setup.php" | grep -c 'wurde angelegt')"
check "Setup: zweiter Benutzer verhindert"  1 "$(curl -s -b "$JAR" -c "$JAR" "$BASE/admin/setup.php" | grep -c 'bereits einen Admin')"

T=$(token "$BASE/admin/login.php")
check "Login: falsches Passwort"            1 "$(curl -s -b "$JAR" -c "$JAR" -d "csrf=$T&username=thomas&password=falsch" "$BASE/admin/login.php" | grep -c 'stimmt nicht')"
check "Login: ohne CSRF"                    1 "$(curl -s -b "$JAR" -c "$JAR" -d "username=thomas&password=ein-sehr-langes-passwort" "$BASE/admin/login.php" | grep -c 'zu lange offen')"
check "Login: richtig"                      302 "$(code -b "$JAR" -c "$JAR" -d "csrf=$T&username=thomas&password=ein-sehr-langes-passwort" "$BASE/admin/login.php")"
check "Übersicht nach Login"                200 "$(code -b "$JAR" "$BASE/admin/index.php")"

echo "Projekt anlegen, ändern, löschen"
T=$(token "$BASE/admin/edit.php")
printf '\x89PNG\r\n\x1a\n' > /tmp/not-an-image.png; echo '<?php echo 1;' > /tmp/evil.php
python3 - <<'PY'
import struct, zlib
def chunk(t, d): c = struct.pack('>I', len(d)) + t + d; return c + struct.pack('>I', zlib.crc32(t + d) & 0xffffffff)
raw = b''.join(b'\x00' + b'\xaa\x33\x44' * 4 for _ in range(4))
png = b'\x89PNG\r\n\x1a\n' + chunk(b'IHDR', struct.pack('>IIBBBBB', 4, 4, 8, 2, 0, 0, 0)) + chunk(b'IDAT', zlib.compress(raw)) + chunk(b'IEND', b'')
open('/tmp/ok.png', 'wb').write(png)
PY
check "Neu: leerer Titel wird abgelehnt"    1 "$(curl -s -b "$JAR" -c "$JAR" -F "csrf=$T" -F "title=" -F "category_id=4" "$BASE/admin/edit.php" | grep -c 'Bitte einen Titel')"
check "Neu: ungültiger Medien-Link"         1 "$(curl -s -b "$JAR" -c "$JAR" -F "csrf=$T" -F "title=Test" -F "category_id=4" -F "media_url=https://example.com/x" "$BASE/admin/edit.php" | grep -c 'Bitte einen Link von')"
check "Neu: PHP-Datei als Bild abgelehnt"   1 "$(curl -s -b "$JAR" -c "$JAR" -F "csrf=$T" -F "title=Test" -F "category_id=4" -F "cover=@/tmp/evil.php;type=image/png" "$BASE/admin/edit.php" | grep -c 'nur JPG-, PNG- und WebP')"
check "Neu: kaputtes PNG abgelehnt"         1 "$(curl -s -b "$JAR" -c "$JAR" -F "csrf=$T" -F "title=Test" -F "category_id=4" -F "cover=@/tmp/not-an-image.png" "$BASE/admin/edit.php" | grep -c 'nur JPG-, PNG- und WebP')"
check "Neu: ohne CSRF-Token"                1 "$(curl -s -b "$JAR" -c "$JAR" -F "title=Test" -F "category_id=4" "$BASE/admin/edit.php" | grep -c 'zu lange offen')"
check "Neu: gültig, mit Bild"               302 "$(code -b "$JAR" -c "$JAR" -F "csrf=$T" -F "title=Mein Tëst <b>Projekt</b>" -F "category_id=2" -F "year=2026" -F "summary=Kurz" -F "description=Absatz eins" -F "media_url=https://youtu.be/dQw4w9WgXcQ" -F "published=1" -F "cover=@/tmp/ok.png;type=image/png" "$BASE/admin/edit.php")"
SLUG=$(curl -s "$BASE/api/projects.php?category=audio" | python3 -c "import json,sys; print(json.load(sys.stdin)['projects'][0]['slug'])")
check "Slug aus Titel (Umlaute, Sonderzeichen)" "mein-test-b-projekt-b" "$SLUG"
check "Neues Projekt erscheint in der API"  1 "$(curl -s "$BASE/api/projects.php?category=audio" | grep -c "mein-test")"
check "Detailseite des neuen Projekts"      200 "$(code "$BASE/projekt.php?slug=$SLUG")"
check "HTML im Titel ist escaped"           0 "$(curl -s "$BASE/projekt.php?slug=$SLUG" | grep -c '<b>Projekt</b>')"
check "YouTube-iframe vorhanden"            1 "$(curl -s "$BASE/projekt.php?slug=$SLUG" | grep -c 'youtube-nocookie.com/embed/dQw4w9WgXcQ')"
COVER=$(curl -s "$BASE/api/projects.php?category=audio" | python3 -c "import json,sys; print(json.load(sys.stdin)['projects'][0]['cover'])")
check "Hochgeladenes Bild ist erreichbar"   200 "$(code "$BASE/$COVER")"
ID=$(curl -s -b "$JAR" "$BASE/admin/index.php" | grep -o 'edit.php?id=[0-9]*' | sort -t= -k2 -n | tail -1 | cut -d= -f2)
T=$(token "$BASE/admin/edit.php?id=$ID")
check "Bearbeiten: speichern, Bild entfernen" 302 "$(code -b "$JAR" -c "$JAR" -F "csrf=$T" -F "id=$ID" -F "title=Umbenannt" -F "category_id=2" -F "remove_cover=1" -F "published=1" "$BASE/admin/edit.php?id=$ID")"
check "Slug bleibt nach Umbenennen stabil"  200 "$(code "$BASE/projekt.php?slug=$SLUG")"
check "Bild nach Entfernen gelöscht"        404 "$(code "$BASE/$COVER")"
T=$(token "$BASE/admin/index.php")
check "Offline nehmen"                      302 "$(code -b "$JAR" -c "$JAR" -d "csrf=$T&action=toggle_publish&id=$ID" "$BASE/admin/index.php")"
check "Entwurf ist öffentlich nicht sichtbar" 404 "$(code "$BASE/projekt.php?slug=$SLUG")"
check "Löschen ohne CSRF wirkt nicht"       302 "$(code -b "$JAR" -c "$JAR" -d "action=delete_project&id=$ID" "$BASE/admin/index.php")"
check "Projekt existiert noch (Admin-Liste)" 1 "$(curl -s -b "$JAR" "$BASE/admin/index.php" | grep -c "edit.php?id=$ID\"")"
T=$(token "$BASE/admin/index.php")
check "Löschen mit CSRF"                    302 "$(code -b "$JAR" -c "$JAR" -d "csrf=$T&action=delete_project&id=$ID" "$BASE/admin/index.php")"
check "Projekt ist weg (Admin-Liste)"       0 "$(curl -s -b "$JAR" "$BASE/admin/index.php" | grep -c "edit.php?id=$ID\"")"

echo "Kontaktformular → Admin"
check "Kontakt: gültige Anfrage"            200 "$(code -H 'Accept: application/json' -d 'name=Erika Muster&email=erika@example.com&subject=Podcast&body=Hallo Thomas, ich möchte einen Podcast starten.' "$BASE/kontakt.php")"
check "Kontakt: ungültige E-Mail"           422 "$(code -H 'Accept: application/json' -d 'name=Erika&email=kaputt&subject=Podcast&body=Hallo Thomas, eine längere Nachricht.' "$BASE/kontakt.php")"
check "Anfrage erscheint im Admin"          1 "$(curl -s -b "$JAR" "$BASE/admin/index.php" | grep -c 'erika@example.com')"

echo "Abmelden"
T=$(token "$BASE/admin/index.php")
check "Logout"                              302 "$(code -b "$JAR" -c "$JAR" -d "csrf=$T" "$BASE/admin/logout.php")"
check "Nach Logout gesperrt"                302 "$(code -b "$JAR" "$BASE/admin/index.php")"

rm -f "$JAR"
[ $fail -eq 0 ] && echo "ALLE TESTS BESTANDEN" || echo "TESTS FEHLGESCHLAGEN"
exit $fail
