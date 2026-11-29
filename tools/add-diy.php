<?php
declare(strict_types=1);
/**
 * Create the DIY paint-your-own products (owner's WhatsApp photos, 29 Nov 2026) and publish their photos.
 * Like the Teachers Box they are normal products (bag, checkout, Payfast and admin just work) but are bought
 * from their own page, /diy/, where customers pick the flower, house designs, letters and paint colours.
 * Run after tools/diy-cut.py:
 *   php -c dev/php.ini tools/add-diy.php
 */
require __DIR__ . '/../app/db.php';
require __DIR__ . '/../app/images.php';

$cat = (int) q("SELECT id FROM categories WHERE slug = 'creative-corner'")->fetchColumn();
$items = [
    // slug, name, cents, description, photos (stems from storage/diy-src, first one is the main photo)
    ['diy-flower-kit', 'DIY Paint-a-Flower Kit', 5000,
        '<p>A plaster flower to paint yourself, with six pots of paint and a brush. Choose a daisy, star flower, rose or water lily on the <a href="/diy/">DIY page</a>.</p>',
        ['01-flower-r50', '02-flower-options']],
    ['diy-succulent-kit', 'DIY Paint-a-Succulent Combo', 5000,
        '<p>Five little plaster succulents to paint, with six pots of paint and a brush.</p>', ['03-succulents-r50']],
    ['diy-teddy-kit', 'DIY Paint-a-Teddy Combo', 3000,
        '<p>A plaster teddy with a heart to paint, with six pots of paint and a brush.</p>', ['04-teddy-r30']],
    ['diy-letter', 'DIY Plaster Letter', 500,
        '<p>One plaster letter to paint, R5 a letter. Spell a name or word on the <a href="/diy/">DIY page</a> and add the paint colours you want (R5 a colour).</p>',
        ['05-letters']],
    ['diy-tall-house', 'DIY Tall Plaster House', 1500,
        '<p>A tall plaster house to paint, R15 a house, in three designs. Pick yours on the <a href="/diy/">DIY page</a> and add the paint colours you want (R5 a colour).</p>',
        ['06-big-houses-r15']],
    ['diy-little-house', 'DIY Little Plaster House', 500,
        '<p>A little plaster house or church to paint, R5 a house. Pick your designs on the <a href="/diy/">DIY page</a> and add the paint colours you want (R5 a colour).</p>',
        ['07-small-houses-a', '08-small-churches', '09-small-houses-b', '10-small-houses-c']],
    ['diy-paint-colour', 'DIY Paint Pot', 500,
        '<p>One pot of paint in the colour you choose, R5 a colour, for your DIY letters and houses.</p>', ['paints']],
];

foreach ($items as [$slug, $name, $cents, $desc, $photos]) {
    $id = (int) q('SELECT id FROM products WHERE slug = ?', [$slug])->fetchColumn();
    if (!$id) {
        q('INSERT INTO products (slug, name, short_desc, description, price_cents, regular_cents, stock_qty, active) VALUES (?,?,?,?,?,?,NULL,1)',
            [$slug, $name, '', $desc, $cents, $cents]);
        $id = (int) db()->lastInsertId();
        echo "Created $name\n";
    }
    q('INSERT OR IGNORE INTO product_categories (product_id, category_id) VALUES (?, ?)', [$id, $cat]);
    foreach ($photos as $sort => $stem) {
        $orig = "diy-$stem.png";
        $path = 'p/diy-' . $stem;
        $shop = STORAGE . "/enhanced/shop/diy-$stem.jpg";
        $cut = STORAGE . "/enhanced/cutout/diy-$stem.png";
        if (!is_file($shop)) {
            echo "  missing $shop\n";
            continue;
        }
        // Keep a copy as the "original" so tools/apply-photos.php finds the same shop + cut-out files later.
        $src = STORAGE . "/diy-src/$stem.png";
        if (is_file($src) && !is_file(STORAGE . "/originals/$orig")) {
            copy($src, STORAGE . "/originals/$orig");
        }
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
}
echo "DIY products ready.\n";
