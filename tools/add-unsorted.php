<?php
declare(strict_types=1);
/**
 * Put the owner's new product photos (29 Nov 2026 batch) on the site as "Unsorted 001" … in the Unsorted
 * category, with no price yet (price 0 = "Price coming soon", not buyable). As the owner gives each one a
 * name, price, stock and category, the product is renamed, priced and moved out of Unsorted.
 * Run after tools/unsorted-cut.py:
 *   php -c dev/php.ini tools/add-unsorted.php
 */
require __DIR__ . '/../app/db.php';
require __DIR__ . '/../app/images.php';

$cat = (int) q("SELECT id FROM categories WHERE slug = 'unsorted'")->fetchColumn();
if (!$cat) {
    q("INSERT INTO categories (slug, name, description, sort, active) VALUES ('unsorted', 'Unsorted', ?, 99, 1)",
        ['New pieces that are still being named and priced. Ask us on WhatsApp about anything you like.']);
    $cat = (int) db()->lastInsertId();
    echo "Created Unsorted category\n";
}

$man = json_decode(file_get_contents(STORAGE . '/unsorted-src/manifest.json'), true);
foreach ($man as $item) {
    $num = sprintf('%03d', $item['u']);
    $slug = "new-$num";
    $id = (int) q('SELECT id FROM products WHERE slug = ?', [$slug])->fetchColumn();
    if (!$id) {
        $name = "Unsorted $num";
        q('INSERT INTO products (slug, name, short_desc, description, price_cents, regular_cents, stock_qty, active) VALUES (?,?,?,?,0,0,NULL,1)',
            [$slug, $name, '', '<p>A new piece, still being named and priced. Ask us about it on WhatsApp.</p>']);
        $id = (int) db()->lastInsertId();
        q('INSERT OR IGNORE INTO product_categories (product_id, category_id) VALUES (?, ?)', [$id, $cat]);
    }
    $name = (string) q('SELECT name FROM products WHERE id = ?', [$id])->fetchColumn();
    foreach ($item['photos'] as $sort => $ph) {
        $stem = 'unsorted-' . $ph['stem'];
        $shop = STORAGE . "/enhanced/shop/$stem.jpg";
        $cut = STORAGE . "/enhanced/cutout/$stem.png";
        if (!is_file($shop)) {
            echo "  missing $shop\n";
            continue;
        }
        $orig = $stem . '.' . pathinfo($ph['file'], PATHINFO_EXTENSION);
        if (!is_file(STORAGE . "/originals/$orig")) {
            copy(STORAGE . '/unsorted-src/' . $ph['file'], STORAGE . "/originals/$orig");
        }
        $path = "p/$stem";
        [$w, $h] = build_webp($shop, $path);
        if (is_file($cut)) {
            build_webp($cut, "$path-cut");
        }
        $have = q('SELECT id FROM product_images WHERE product_id = ? AND path = ?', [$id, $path])->fetchColumn();
        if ($have) {
            q('UPDATE product_images SET width = ?, height = ?, sort = ? WHERE id = ?', [$w, $h, $sort, $have]);
        } else {
            q('INSERT INTO product_images (product_id, original, path, alt, width, height, sort) VALUES (?,?,?,?,?,?,?)',
                [$id, $orig, $path, $name, $w, $h, $sort]);
        }
    }
    echo "$name\n";
}
echo "Unsorted products ready.\n";
