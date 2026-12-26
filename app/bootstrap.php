<?php
declare(strict_types=1);

require __DIR__ . '/db.php';
require __DIR__ . '/images.php';
require_once __DIR__ . '/shop.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/views/partials.php';   // the footer needs it on every page

date_default_timezone_set('Africa/Johannesburg');

$https = ($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
session_name('alora');
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
session_start();

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: SAMEORIGIN');
if ($https) {
    header('Strict-Transport-Security: max-age=31536000');
}

// ---- Output helpers ---------------------------------------------------------

function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');   // &#039; works in every email app
}

function money(int $cents): string
{
    return 'R' . number_format($cents / 100, 2, ',', ' ');
}

function asset(string $path): string
{
    $file = PUBLIC_DIR . '/assets/' . $path;
    return '/assets/' . $path . (is_file($file) ? '?v=' . filemtime($file) : '');
}

/** Responsive <img> for a media base path like "p/bracelets". */
function img(?string $path, string $alt, string $sizes = '(min-width: 900px) 25vw, 50vw', string $attrs = ''): string
{
    if (!$path) {
        return '<div class="img-missing" aria-hidden="true"></div>';
    }
    $set = implode(', ', array_map(fn ($w) => "/media/$path-$w.webp {$w}w", IMAGE_WIDTHS));
    return '<img src="/media/' . e($path) . '-600.webp" srcset="' . e($set) . '" sizes="' . e($sizes) . '" alt="' . e($alt) . '" ' . $attrs . '>';
}

/** A swatch colour for an option name like "Dusty pink" (unknown names get the shop's sand). */
function colour_hex(string $name): string
{
    if (preg_match('/^(.+?) (?:&|and) (.+)$/i', $name, $m)) {      // "Pink & blue": one flows into the other
        return 'linear-gradient(to top, ' . colour_hex($m[1]) . ' 30%, ' . colour_hex($m[2]) . ' 70%)';
    }
    return [
        'navy' => '#1f2f6b', 'sky blue' => '#4fb3e8', 'raspberry' => '#d8315b', 'pink' => '#f39ac0', 'orange' => '#f28c28',
        'yellow' => '#f6d23a', 'green' => '#3bb54a', 'dark green' => '#1d6b3a', 'purple' => '#8a5cc7', 'blue' => '#3f7fd8',
        'dusty pink' => '#d9a3a8', 'turquoise' => '#43c1c0', 'dark blue' => '#2a3f7a', 'silver' => '#c8c8cc', 'gold' => '#c9a46a',
        'cream' => '#f1e6cc', 'red' => '#d23b3b', 'black' => '#222222', 'white' => '#ffffff',
        'lilac' => '#c3a9dc', 'peach' => '#f7b99a', 'brown' => '#7a5236', 'grey' => '#9a9a9a', 'light blue' => '#a9d2ee', 'light pink' => '#f7c6d6', 'lime' => '#b5d33d', 'maroon' => '#7b2233', 'beige' => '#e0cfae', 'mint' => '#a9dcc3', 'rose gold' => '#d9a08f', 'brick' => '#b5532f', 'cream white' => '#f1e6cc', 'tan' => '#b98a5e', 'mint green' => '#a9dcc3',
    ][strtolower($name)] ?? '#e8dcc5';
}

function whatsapp_link(string $text): string
{
    return 'https://wa.me/' . setting('whatsapp', '27817371752') . '?text=' . rawurlencode($text);
}

/** The WhatsApp logo, sized to the text it sits next to (buttons and links that open WhatsApp). */
function wa_icon(): string
{
    return '<svg class="ico-wa" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm0 18.2a8.2 8.2 0 0 1-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.3-.4.2-.4.7-1.3.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.7 11.8 11.8 0 0 0 4.5 4c1.7.7 2.3.8 3.2.6.5-.1 1.5-.6 1.7-1.2.2-.6.2-1.1.2-1.2-.1-.1-.3-.2-.5-.3z"/></svg>';
}

/** An envelope, for "Email us". */
function mail_icon(): string
{
    return '<svg class="ico-wa" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="M3.5 6.5 12 13l8.5-6.5"/></svg>';
}

function view(string $name, array $data = []): void
{
    extract($data, EXTR_SKIP);
    ob_start();
    require __DIR__ . "/views/$name.php";
    $content = ob_get_clean();
    require __DIR__ . '/views/layout.php';
}

function redirect(string $to, int $code = 303): never
{
    header('Location: ' . $to, true, $code);
    exit;
}

function not_found(): never
{
    http_response_code(404);
    view('404', ['title' => 'Page not found']);
    exit;
}

// ---- Security ---------------------------------------------------------------

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function csrf_check(): void
{
    if (!hash_equals(csrf_token(), (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('Your session expired. Please go back and try again.');
    }
}

function flash(?string $msg = null): ?string
{
    if ($msg !== null) {
        $_SESSION['flash'] = $msg;
        return null;
    }
    $m = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $m;
}

// ---- Catalogue --------------------------------------------------------------

const PRODUCT_COLS = 'p.id, p.slug, p.name, p.price_cents, p.regular_cents, p.stock_qty, p.options, p.option_stock, p.digital_file,
    (SELECT path FROM product_images i WHERE i.product_id = p.id ORDER BY sort LIMIT 1) AS image';

function categories(): array
{
    return q('SELECT c.*, (SELECT COUNT(*) FROM product_categories pc JOIN products p ON p.id = pc.product_id
              WHERE pc.category_id = c.id AND p.active = 1) AS n
              FROM categories c WHERE c.active = 1 ORDER BY c.sort')->fetchAll();
}

function in_stock(array $p): bool
{
    return $p['stock_qty'] === null || (int) $p['stock_qty'] > 0;
}

/** How many of this colour are left; null when colours are not counted for this product. */
function option_left(array $p, ?string $opt): ?int
{
    $n = $opt === null || empty($p['option_stock']) ? null : (json_decode($p['option_stock'], true)[$opt] ?? null);
    return $n === null ? null : max(0, (int) $n);
}

/** A colour was sold (or came back): order lines are named "Pencil – Pink". */
function move_option_stock(int $productId, string $line, int $by): void
{
    $counts = json_decode((string) q('SELECT option_stock FROM products WHERE id = ?', [$productId])->fetchColumn(), true) ?: [];
    foreach ($counts as $opt => $n) {
        if ($n !== null && str_ends_with($line, " – $opt")) {
            $counts[$opt] = max(0, $n + $by);
            q('UPDATE products SET option_stock = ? WHERE id = ?', [json_encode($counts, JSON_UNESCAPED_UNICODE), $productId]);
            return;
        }
    }
}

/** Products a customer can actually buy (active and priced). */
/** Bought from their own pages (/mystery-scoop/, /build-a-box/, /teachers-box/), so they stay out of the shop grids. */
const SPECIAL_SLUGS = "'mystery-scoop', 'build-a-box-gift-box', 'teachers-box', 'teachers-box-combo-1', 'teachers-box-combo-2','teachers-box-sticker-pack', 'teachers-box-sticky-notes', 'teachers-box-eraser', 'teachers-box-stapler', "
    . "'diy-flower-kit', 'diy-succulent-kit', 'diy-teddy-kit', 'diy-letter', 'diy-tall-house', 'diy-little-house', 'diy-paint-colour', 'blind-date-book'";

/** DIY pieces are chosen on /diy/ (which flower, letters, colours): their cards in Creative Corner go to the right part of that page. */
const DIY_PLACES = ['diy-flower-kit' => 'flower', 'diy-succulent-kit' => 'succulent', 'diy-teddy-kit' => 'teddy',
    'diy-letter' => 'letters', 'diy-tall-house' => 'tall', 'diy-little-house' => 'little'];

/** Blind Date with a Book: the shopper picks a genre, a language and a favourite colour, we pick the rest. */
const BOOK_LANGUAGES = ['English', 'Afrikaans'];
const BOOK_GENRES = ['Romance', 'Thriller', 'Crime & detective', 'Fantasy', 'Historical fiction', 'Contemporary fiction', 'Christian',
    'Young adult', "Children's", 'Horror', 'Science fiction', 'True stories', 'Self-help', 'Motivational', 'Surprise me'];
const BOOK_COLOURS = ['Green' => '#6d7a45', 'Pink' => '#d99aa5', 'Red' => '#a63a3a', 'Yellow' => '#d9b04c', 'Blue' => '#5f82a6',
    'Purple' => '#8a6fa8', 'Cream' => '#d8c6a4', 'Black' => '#2b2723'];

/** Events people can book us for: name => one line about it. No prices yet: every request gets its own quote. */
const EVENT_TYPES = [
    'Sip and Paint' => 'A relaxed painting evening or afternoon with something nice to drink. No experience needed.',
    'Paint and Plant' => 'Everyone paints a pot, plants a succulent in it and takes it home.',
    'Cake or cookie decorating' => 'Paint and pipe your own little cake or cookies.',
    'Bible journaling and flowers' => 'Quiet time together with journaling, pens and fresh flowers.',
    'Flower building blocks' => 'Build a flower that never wilts, piece by piece.',
    "Kids' paint party" => 'Little ones paint their own plaster figures or picture and take it home.',
    'Bridal shower' => 'Something creative to make together before the big day.',
    'Baby shower' => 'A calm, pretty activity for the mom-to-be and her guests.',
    'Birthday party' => 'Painting or crafting as the heart of the party, for any age.',
    'Ladies evening or church group' => 'An evening of making something beautiful together.',
    'Team or school event' => 'A creative break for your team, staff or class.',
    'Something else' => 'Have your own idea? Tell us about it.',
];

/** Photos from events we have hosted (media/events): file => [caption, what the photo shows]. Only photos without guests' faces. */
const EVENT_PHOTOS = [
    'sip-and-paint' => ['Sip and Paint', 'A guest paints gold dots on a deep blue gin glass, with paints and a pink drink on the table'],
    'paint-and-plant' => ['Paint and Plant', 'Bright hand-painted pots with succulents and little butterflies on a table'],
    'bridal-shower' => ['Bridal shower', 'A long wooden table set with gold plates, floral napkins and fairy lights'],
    'flower-picking' => ['Bible journaling and flower picking', 'A guest holds a big bunch of freshly picked dahlias'],
    'cake-painting' => ['Cake decorating', 'A small cake covered in piped pink, orange and purple flowers'],
    'flower-blocks' => ['Flower building blocks', 'Hands build a blue flower from small building blocks'],
    'painted-pots' => ['Succulents to take home', 'Guests hold their painted pots with succulents together in a circle'],
    'painted-glasses' => ['Glass painting', 'A row of glasses painted by guests, between pink and green balloons'],
];

/** The book is on sale as soon as it has a price (phone app or admin); until then no link shows. */
function book_on_sale(): bool
{
    static $on;
    return $on ??= (bool) q("SELECT 1 FROM products WHERE slug = 'blind-date-book' AND active = 1 AND price_cents > 0")->fetchColumn();
}

function products(string $where = '1', array $args = [], string $order = 'p.id DESC', int $limit = 500, bool $withSpecials = false, bool $withUnpriced = false): array
{
    return q("SELECT " . PRODUCT_COLS . " FROM products p
              WHERE p.active = 1 " . ($withUnpriced ? "" : "AND p.price_cents > 0 ") . ($withSpecials ? "" : "AND p.slug NOT IN (" . SPECIAL_SLUGS . ")") . " AND ($where) ORDER BY $order LIMIT $limit", $args)->fetchAll();
}

// ---- Bag (stored in the session as product id => quantity) -------------------

function bag(): array
{
    return $_SESSION['bag'] ?? [];
}

function bag_count(): int
{
    return array_sum(bag());
}

/** A bag key is the product id, or "id|Colour" when the customer chose a colour. Returns [id, colour or null]. */
function bag_key_parts(int|string $key): array
{
    $k = (string) $key;
    $i = strpos($k, '|');
    return $i === false ? [(int) $k, null] : [(int) substr($k, 0, $i), substr($k, $i + 1)];
}

/** The colour choices of a product (empty when it has none). */
function product_options(array $p): array
{
    if (($p['slug'] ?? '') === 'blind-date-book') {
        $all = [];
        foreach (BOOK_GENRES as $g) foreach (BOOK_LANGUAGES as $l) foreach (BOOK_COLOURS as $c => $_) $all[] = "$g, $l, $c";
        return $all;
    }
    return !empty($p['options']) ? (json_decode($p['options'], true) ?: []) : [];
}

/** Bag lines with current prices and stock, quantities capped at what is in stock. */
/** True when every line in the bag is a download (nothing to post, so no delivery fee). */
function bag_is_digital(array $lines): bool
{
    return $lines && !array_filter($lines, fn ($l) => empty($l['digital_file']));
}

function bag_lines(): array
{
    $bag = bag();
    if (!$bag) {
        return [];
    }
    $ids = implode(',', array_unique(array_map(fn ($k) => bag_key_parts($k)[0], array_keys($bag))));
    $byId = [];
    foreach (products("p.id IN ($ids)", [], "p.id DESC", 500, true) as $p) {
        $byId[$p['id']] = $p;
    }
    $lines = [];
    $used = [];                                            // stock is per product, shared by its colours
    foreach ($bag as $key => $qty) {
        [$id, $opt] = bag_key_parts($key);
        $p = $byId[$id] ?? null;
        if (!$p || ($opt !== null && !in_array($opt, product_options($p), true))) {
            continue;
        }
        if ($p['stock_qty'] !== null) {
            $qty = min($qty, (int) $p['stock_qty'] - ($used[$id] ?? 0));
        }
        if (($left = option_left($p, $opt)) !== null) {
            $qty = min($qty, $left);
        }
        if (!empty($p['digital_file'])) {
            $qty = min($qty, 1);                           // a download: one copy is all anyone needs
        }
        if ($qty > 0) {
            $used[$id] = ($used[$id] ?? 0) + $qty;
            $lines[] = array_merge($p, ['key' => (string) $key, 'option' => $opt,
                'name' => $opt === null ? $p['name'] : $p['name'] . ' – ' . $opt,
                'qty' => $qty, 'line_cents' => $qty * $p['price_cents']]);
        }
    }
    return $lines;
}
