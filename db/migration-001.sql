-- Migration 001 (Dezember 2026): Cache für oEmbed-Antworten
-- Nur nötig, wenn schema.sql schon früher importiert wurde. In phpMyAdmin ausführen.

CREATE TABLE IF NOT EXISTS oembed_cache (
  url_hash    CHAR(64) PRIMARY KEY,           -- SHA-256 der Medien-URL
  payload     TEXT NOT NULL,                  -- JSON-Antwort des Anbieters
  fetched_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
