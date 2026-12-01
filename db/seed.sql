-- Startinhalte für das Portfolio (aus den Texten der Startseite).
-- Nach schema.sql in phpMyAdmin importieren. Danach pflegst du alles im Admin-Bereich.
-- INSERT IGNORE: eine zweite Ausführung legt nichts doppelt an (slug ist eindeutig).

SET NAMES utf8mb4;

INSERT IGNORE INTO projects (category_id, title, slug, client, year, summary, description, media_url, featured, published) VALUES
((SELECT id FROM categories WHERE slug = 'podcast'),
 'Kadermeeting', 'kadermeeting', 'Gastropodcast', 2023,
 'Geschichten aus Küche, Service und Bar, erzählt von zwei, die selbst serviert haben.',
 'Kadermeeting ist ein wöchentlicher Gastropodcast mit Simon Trittibach und Thomas Häder, seit 2023 mit über 70 Folgen.',
 'https://open.spotify.com/show/7yO5dUglRkjZVX8m4LhknD', 1, 1),

((SELECT id FROM categories WHERE slug = 'podcast'),
 'Drei Gänge mit, …', 'drei-gaenge-mit', 'Gesprächspodcast', 2024,
 'Ein Gast, ein Tisch, ein langes Gespräch.',
 'Interviewpodcast mit einem Gast pro Folge, 2024 bis 2025.',
 'https://open.spotify.com/show/15kKWYeRcbJ69bHJuAAxgy', 0, 1),

((SELECT id FROM categories WHERE slug = 'podcast'),
 'Companeros', 'companeros', 'Pilgerpodcast', 2024,
 'Gespräche im Gehen, Schritt für Schritt auf dem Pilgerweg.',
 'Pilgerpodcast: Gespräche unterwegs, aufgenommen auf dem Weg.',
 'https://open.spotify.com/show/71mMojX0SqHyE8f4SGxnHT', 0, 1),

((SELECT id FROM categories WHERE slug = 'podcast'),
 'Podcast Zürich', 'podcast-zuerich', 'Podcast Zürich', NULL,
 'Ich führe Aufnahmen so, dass Gäste das Mikrofon vergessen.',
 'Als Podcast Operator im Studio Podcast Zürich: Ton, Regie und Gastbetreuung für Produktionen.',
 NULL, 0, 1),

((SELECT id FROM categories WHERE slug = 'film'),
 'SWISS PGA – Turniermomente als Reels', 'swiss-pga-reels', 'SWISS PGA', NULL,
 'Ein Schlag dauert eine Sekunde. Die Stille davor erzählt den Rest.',
 'Turniermomente der SWISS PGA als Reels im Hochformat 9:16.',
 NULL, 0, 1),

((SELECT id FROM categories WHERE slug = 'moderation'),
 'Once upon a time…', 'once-upon-a-time', 'The Hall, Dübendorf', NULL,
 'Jedes Märchen beginnt mit jemandem, der die Tür aufhält.',
 'Eine Märchen-Show, von der Begrüssung bis zum letzten Bissen, live in The Hall in Dübendorf.',
 NULL, 0, 1);
