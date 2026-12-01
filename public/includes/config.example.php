<?php
/**
 * Vorlage für die Konfiguration.
 * 1. Diese Datei kopieren und als config.php speichern
 * 2. Echte Zugangsdaten aus dem Hostpoint-Control-Panel eintragen
 * 3. config.php NIE committen (steht in .gitignore) – per FTP einmalig hochladen
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'DEIN_DB_NAME');
define('DB_USER', 'DEIN_DB_USER');
define('DB_PASS', 'DEIN_DB_PASSWORT');

// E-Mail, an die Kontaktanfragen gehen
define('CONTACT_MAIL', 'deine@mail.ch');

// Einmal-Token für admin/setup.php (legt den ersten Admin-Benutzer an).
// Langen, zufälligen Wert wählen. Nach dem Anlegen des Benutzers wieder löschen.
// define('SETUP_TOKEN', 'hier-einen-langen-zufaelligen-text');
