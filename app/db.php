<?php
declare(strict_types=1);

/** Paths. app/ and storage/ live outside the public web root. */
const ROOT = __DIR__ . '/..';
const STORAGE = ROOT . '/storage';
// The web root is public/ on this PC and public_html/ on xneelo.
define('PUBLIC_DIR', is_dir(ROOT . '/public_html') ? ROOT . '/public_html' : ROOT . '/public');

function db(): PDO
{
    static $pdo = null;
    if ($pdo) {
        return $pdo;
    }
    $file = getenv('ALORA_DB') ?: STORAGE . '/alora.sqlite';   // tests point this at a throwaway copy
    $fresh = !is_file($file);
    $pdo = new PDO('sqlite:' . $file, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON; PRAGMA journal_mode = WAL; PRAGMA busy_timeout = 5000;');
    if ($fresh) {
        $pdo->exec(file_get_contents(__DIR__ . '/schema.sql'));
    }
    // Migrations (PRAGMA user_version): 1 = products.options (JSON list of colour choices).
    if ((int) $pdo->query('PRAGMA user_version')->fetchColumn() < 1) {
        $cols = $pdo->query('PRAGMA table_info(products)')->fetchAll(PDO::FETCH_COLUMN, 1);
        if (!in_array('options', $cols, true)) {
            $pdo->exec('ALTER TABLE products ADD COLUMN options TEXT');
        }
        $pdo->exec('PRAGMA user_version = 1');
    }
    // 2 = digital products: products.digital_file (a file in storage/digital) + one-time download links.
    if ((int) $pdo->query('PRAGMA user_version')->fetchColumn() < 2) {
        $cols = $pdo->query('PRAGMA table_info(products)')->fetchAll(PDO::FETCH_COLUMN, 1);
        if (!in_array('digital_file', $cols, true)) {
            $pdo->exec('ALTER TABLE products ADD COLUMN digital_file TEXT');
        }
        $pdo->exec("CREATE TABLE IF NOT EXISTS downloads (
            id         INTEGER PRIMARY KEY,
            order_id   INTEGER NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
            product_id INTEGER REFERENCES products(id) ON DELETE SET NULL,
            name       TEXT NOT NULL,
            file       TEXT NOT NULL,
            token      TEXT NOT NULL UNIQUE,
            expires_at TEXT NOT NULL,
            used_at    TEXT,
            created_at TEXT NOT NULL DEFAULT (datetime('now'))
        )");
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_downloads_order ON downloads(order_id)');
        $pdo->exec('PRAGMA user_version = 2');
    }
    // 3 = owner's walk-through 14 Dec 2026: products taken out, cookie box text, new photos.
    if ((int) $pdo->query('PRAGMA user_version')->fetchColumn() < 3) {
        $pdo->beginTransaction();
        (require __DIR__ . '/migrations/3-walkthrough-14dec.php')($pdo);
        $pdo->exec('PRAGMA user_version = 3');
        $pdo->commit();
    }
    // 4 = the Alora phone app: phones that stay signed in, and where their notifications go.
    if ((int) $pdo->query('PRAGMA user_version')->fetchColumn() < 4) {
        $pdo->exec("CREATE TABLE IF NOT EXISTS app_devices (
            id         INTEGER PRIMARY KEY,
            staff_id   INTEGER NOT NULL REFERENCES staff(id) ON DELETE CASCADE,
            token_hash TEXT NOT NULL UNIQUE,
            label      TEXT NOT NULL DEFAULT '',
            endpoint   TEXT,
            p256dh     TEXT,
            auth       TEXT,
            n_placed   INTEGER NOT NULL DEFAULT 1,
            n_paid     INTEGER NOT NULL DEFAULT 1,
            n_remind   INTEGER NOT NULL DEFAULT 1,
            created_at TEXT NOT NULL DEFAULT (datetime('now')),
            seen_at    TEXT NOT NULL DEFAULT (datetime('now'))
        )");
        $pdo->exec('PRAGMA user_version = 4');
    }
    // 5 = the selling calendar in the phone app: when to start promoting what, with reminders.
    if ((int) $pdo->query('PRAGMA user_version')->fetchColumn() < 5) {
        $pdo->exec('BEGIN IMMEDIATE');
        if ((int) $pdo->query('PRAGMA user_version')->fetchColumn() < 5) {   // another visit may have been first
            $pdo->exec("CREATE TABLE IF NOT EXISTS promos (
                id        INTEGER PRIMARY KEY,
                day       TEXT NOT NULL,
                end_day   TEXT,
                start_day TEXT NOT NULL,
                event     TEXT NOT NULL,
                type      TEXT NOT NULL DEFAULT '',
                idea      TEXT NOT NULL DEFAULT '',
                status    TEXT NOT NULL DEFAULT 'todo',
                checked   TEXT NOT NULL DEFAULT '',
                notes     TEXT NOT NULL DEFAULT '',
                mine      TEXT NOT NULL DEFAULT '',
                reminded  INTEGER NOT NULL DEFAULT 0
            )");
            $add = $pdo->prepare('INSERT INTO promos (day, end_day, start_day, event, type, idea, status, checked, notes, mine) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            foreach (require __DIR__ . '/migrations/5-selling-calendar.php' as $row) {
                $add->execute(array_map(fn ($v, $i) => $i === 1 ? $v : (string) $v, $row, array_keys($row)));
            }
            $pdo->exec('ALTER TABLE app_devices ADD COLUMN n_promo INTEGER NOT NULL DEFAULT 1');
            $pdo->exec('PRAGMA user_version = 5');
        }
        $pdo->exec('COMMIT');
    }
    // 6 = Blind Date with a Book: made without a price, it goes on sale when the owner fills in the price.
    //     And events: requests from /events/ and her own bookings, for the Events calendar in the phone app.
    //     And stock per colour.
    if ((int) $pdo->query('PRAGMA user_version')->fetchColumn() < 6) {
        $pdo->exec('BEGIN IMMEDIATE');
        if ((int) $pdo->query('PRAGMA user_version')->fetchColumn() < 6) {
            $pdo->exec("INSERT OR IGNORE INTO products (slug, name, short_desc, description, price_cents, regular_cents, stock_qty, active)
                VALUES ('blind-date-book', 'Blind Date with a Book', '', '<p>A surprise book in the genre you love, wrapped by hand in your favourite colour, with a few little treats chosen by us.</p>', 0, 0, NULL, 1)");
            $pdo->exec("CREATE TABLE IF NOT EXISTS events (
                id         INTEGER PRIMARY KEY,
                day        TEXT NOT NULL,
                time       TEXT NOT NULL DEFAULT '',
                type       TEXT NOT NULL,
                name       TEXT NOT NULL,
                phone      TEXT NOT NULL DEFAULT '',
                email      TEXT NOT NULL DEFAULT '',
                place      TEXT NOT NULL DEFAULT '',
                people     INTEGER,
                message    TEXT NOT NULL DEFAULT '',
                status     TEXT NOT NULL DEFAULT 'new',
                mine       TEXT NOT NULL DEFAULT '',
                created_at TEXT NOT NULL DEFAULT (datetime('now'))
            )");
            $pdo->exec('ALTER TABLE products ADD COLUMN option_stock TEXT');   // how many of each colour: {"Pink": 2}
            $pdo->exec('ALTER TABLE app_devices ADD COLUMN n_event INTEGER NOT NULL DEFAULT 1');
            $pdo->exec('PRAGMA user_version = 6');
        }
        $pdo->exec('COMMIT');
    }
    // 7 = Mystery Books is a category of its own (owner, 26 Dec 2026), with the book in it.
    if ((int) $pdo->query('PRAGMA user_version')->fetchColumn() < 7) {
        $pdo->exec('BEGIN IMMEDIATE');
        if ((int) $pdo->query('PRAGMA user_version')->fetchColumn() < 7) {
            $pdo->exec("INSERT OR IGNORE INTO categories (slug, name, description, image, sort, active)
                VALUES ('mystery-books', 'Mystery Books', 'A blind date with a book, in English or Afrikaans.', 'c/mystery-books-still', 8, 1)");
            $pdo->exec("INSERT OR IGNORE INTO product_categories (product_id, category_id)
                SELECT p.id, c.id FROM products p, categories c WHERE p.slug = 'blind-date-book' AND c.slug = 'mystery-books'");
            $pdo->exec("INSERT INTO product_images (product_id, original, path, alt, width, height)
                SELECT id, 'mystery-books.png', 'c/mystery-books-still', 'Blind Date with a Book', 1344, 1800 FROM products
                WHERE slug = 'blind-date-book' AND id NOT IN (SELECT product_id FROM product_images)");
            $pdo->exec('PRAGMA user_version = 7');
        }
        $pdo->exec('COMMIT');
    }
    // 8 = events she makes up herself (own = 1) next to events customers ask for, each with its own colour in the app.
    if ((int) $pdo->query('PRAGMA user_version')->fetchColumn() < 8) {
        $pdo->exec('BEGIN IMMEDIATE');
        if ((int) $pdo->query('PRAGMA user_version')->fetchColumn() < 8) {
            $pdo->exec('ALTER TABLE events ADD COLUMN own INTEGER NOT NULL DEFAULT 0');
            $pdo->exec('PRAGMA user_version = 8');
        }
        $pdo->exec('COMMIT');
    }
    // 9 = invoices for events: one per event, made in the phone app, opened by the customer with a private link.
    if ((int) $pdo->query('PRAGMA user_version')->fetchColumn() < 9) {
        $pdo->exec('BEGIN IMMEDIATE');
        if ((int) $pdo->query('PRAGMA user_version')->fetchColumn() < 9) {
            $pdo->exec("CREATE TABLE IF NOT EXISTS event_invoices (
                id            INTEGER PRIMARY KEY,
                event_id      INTEGER NOT NULL UNIQUE REFERENCES events(id),
                number        TEXT NOT NULL UNIQUE,
                items         TEXT NOT NULL,
                total_cents   INTEGER NOT NULL,
                deposit_cents INTEGER NOT NULL,
                paid_cents    INTEGER NOT NULL DEFAULT 0,
                note          TEXT NOT NULL DEFAULT '',
                token         TEXT NOT NULL,
                created_at    TEXT NOT NULL DEFAULT (datetime('now')),
                updated_at    TEXT NOT NULL DEFAULT (datetime('now'))
            )");
            $pdo->exec('PRAGMA user_version = 9');
        }
        $pdo->exec('COMMIT');
    }
    // 10 = the mystery book gets its photo-like picture (owner, 27 Dec 2026). A new name, so no phone keeps showing the old one.
    if ((int) $pdo->query('PRAGMA user_version')->fetchColumn() < 10) {
        $pdo->exec('BEGIN IMMEDIATE');
        if ((int) $pdo->query('PRAGMA user_version')->fetchColumn() < 10) {
            $pdo->exec("UPDATE categories SET image = 'c/mystery-books-photo' WHERE image = 'c/mystery-books-still'");
            $pdo->exec("UPDATE product_images SET path = 'c/mystery-books-photo' WHERE path = 'c/mystery-books-still'");
            $pdo->exec('PRAGMA user_version = 10');
        }
        $pdo->exec('COMMIT');
    }
    // Owner's iPad review 24 Dec 2026: prices, one Spa Set, products taken out, pick-up, ivory photos. Remembered under
    // its own settings key (not a version number), so it never gets in the way of the phone app's version 4.
    $done = "SELECT 1 FROM settings WHERE key = 'review_24dec'";
    if (!$pdo->query($done)->fetchColumn()) {
        $pdo->exec('BEGIN IMMEDIATE');
        if (!$pdo->query($done)->fetchColumn()) {
            (require __DIR__ . '/migrations/review-24dec.php')($pdo);
            $pdo->exec("INSERT INTO settings (key, value) VALUES ('review_24dec', '1')");
        }
        $pdo->exec('COMMIT');
    }
    return $pdo;
}

function q(string $sql, array $args = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($args);
    return $st;
}

function setting(string $key, ?string $default = null): ?string
{
    $v = q('SELECT value FROM settings WHERE key = ?', [$key])->fetchColumn();
    return $v === false ? $default : $v;
}

function set_setting(string $key, string $value): void
{
    q('INSERT INTO settings(key, value) VALUES(?, ?) ON CONFLICT(key) DO UPDATE SET value = excluded.value', [$key, $value]);
}
