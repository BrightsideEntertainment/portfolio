<?php
/**
 * Zentrale Datenbankverbindung (PDO).
 * Überall einbinden mit: require_once __DIR__ . '/db.php';
 *
 * Normalbetrieb: MySQL/MariaDB auf Hostpoint (Zugangsdaten aus config.php).
 * Nur für lokale Tests: Ist DB_DSN definiert (z. B. 'sqlite:/tmp/test.db'), wird dieser Wert verwendet.
 */
if (is_file(__DIR__ . '/config.php')) {
    require_once __DIR__ . '/config.php';
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        if (!defined('DB_DSN') && !defined('DB_HOST')) {
            throw new RuntimeException('config.php fehlt: Datenbank ist nicht eingerichtet.');
        }
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ];
        if (defined('DB_DSN')) {
            $pdo = new PDO(DB_DSN, null, null, $options);
        } else {
            $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            $options[PDO::ATTR_EMULATE_PREPARES] = false;
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        }
    }
    return $pdo;
}
