<?php
// Owner's review of the preview, 7 Dec 2026. Re-runnable. Run AFTER tools/owner-review-1dec.php.
//   php -c dev/php.ini tools/owner-review-7dec.php
declare(strict_types=1);
require __DIR__ . '/../app/db.php';

$catId = array_column(q('SELECT slug, id FROM categories')->fetchAll(), 'id', 'slug');
$pid = fn (string $slug) => (int) q('SELECT id FROM products WHERE slug = ?', [$slug])->fetchColumn();

// Zip pouches are stationery, not accessories.
$id = $pid('zip-pouches') ?: exit("no zip-pouches\n");
q('DELETE FROM product_categories WHERE product_id = ?', [$id]);
q('INSERT INTO product_categories (product_id, category_id) VALUES (?, ?)', [$id, $catId['stationary-lovers']]);
echo "zip-pouches -> stationary-lovers\n";

// Basic Spa Kit R100.
q('UPDATE products SET price_cents = 10000, regular_cents = 10000 WHERE slug = ?', ['basic-spa-kit']);
echo "basic-spa-kit R100\n";

// Ready Packed Gifts without the DIY kits: anything in Creative Corner comes out of the gifts.
$n = q('DELETE FROM product_categories WHERE category_id = ? AND product_id IN
        (SELECT product_id FROM product_categories WHERE category_id = ?)', [$catId['ready-packed-gifts'], $catId['creative-corner']])->rowCount();
echo "DIY kits taken out of Ready Packed Gifts: $n\n";
