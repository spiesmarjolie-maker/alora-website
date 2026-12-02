<?php
// Digital Downloads category + one product per PDF in tools/digital/products.json (run tools/make-digital.py first).
// Price = R5 per page (owner, 2 Dec 2026). Safe to run again: updates in place.
//   php -c dev/php.ini tools/add-digital.php
declare(strict_types=1);
require __DIR__ . '/../app/db.php';
require __DIR__ . '/../app/images.php';

const PER_PAGE_CENTS = 500;

$cat = q("SELECT id FROM categories WHERE slug = 'digital-downloads'")->fetchColumn();
if (!$cat) {
    $sort = (int) q('SELECT COALESCE(MAX(sort), 0) + 1 FROM categories')->fetchColumn();   // after all the others
    q("INSERT INTO categories (slug, name, description, sort) VALUES ('digital-downloads', 'Digital Downloads', ?, ?)",
        ['Printable PDFs for calm, kindness and self-care. Instant download after payment, no delivery fee.', $sort]);
    $cat = db()->lastInsertId();
}

$spec = json_decode(file_get_contents(__DIR__ . '/digital/products.json'), true);
foreach ($spec as $s) {
    $file = $s['slug'] . '.pdf';
    is_file(STORAGE . "/digital/$file") || exit("missing storage/digital/$file: run tools/make-digital.py\n");
    $pages = count($s['pages']);
    $price = $pages * PER_PAGE_CENTS;
    $short = '<p>' . htmlspecialchars($s['blurb']) . '</p><p><strong>Printable PDF, ' . $pages . ' A4 pages.</strong> Instant download after payment, no delivery fee.</p>';
    $desc = '<p>' . htmlspecialchars($s['blurb']) . '</p><ul><li>' . $pages . ' A4 portrait pages plus a cover</li>'
        . '<li>Print at home or at a print shop, or fill it in on a tablet</li><li>For your own personal use</li></ul>';
    $id = q('SELECT id FROM products WHERE slug = ?', [$s['slug']])->fetchColumn();
    if ($id) {
        q("UPDATE products SET name=?, short_desc=?, description=?, price_cents=?, regular_cents=?, stock_qty=NULL, digital_file=?, active=1, updated_at=datetime('now') WHERE id=?",
            [$s['name'], $short, $desc, $price, $price, $file, $id]);
    } else {
        q('INSERT INTO products (slug, name, sku, short_desc, description, price_cents, regular_cents, stock_qty, digital_file) VALUES (?,?,?,?,?,?,?,NULL,?)',
            [$s['slug'], $s['name'], 'PDF-' . strtoupper(substr(md5($s['slug']), 0, 5)), $short, $desc, $price, $price, $file]);
        $id = db()->lastInsertId();
    }
    q('INSERT OR IGNORE INTO product_categories VALUES (?, ?)', [$id, $cat]);

    q('DELETE FROM product_images WHERE product_id = ?', [$id]);
    foreach (['cover' => $s['name'] . ' printable PDF cover', 'inside' => 'A peek inside ' . $s['name']] as $k => $alt) {
        $path = "p/{$s['slug']}-$k";
        foreach (glob(PUBLIC_DIR . "/media/$path-*.webp") as $old) {
            unlink($old);
        }
        [$w, $h] = build_webp(STORAGE . "/originals/digital/{$s['slug']}-$k.png", $path);
        q('INSERT INTO product_images (product_id, original, path, alt, width, height, sort) VALUES (?,?,?,?,?,?,?)',
            [$id, "digital/{$s['slug']}-$k.png", $path, $alt, $w, $h, $k === 'cover' ? 0 : 1]);
    }
    printf("%-26s %2d pages  R%d\n", $s['slug'], $pages, $price / 100);
}
