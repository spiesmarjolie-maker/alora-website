<?php
// Owner's walk-through of the preview, 1 Dec 2026: category moves, pieces to take off the shop, price changes.
// Re-runnable. Run AFTER tools/unsorted-names.php (which resets the Unsorted pieces' categories).
//   php -c dev/php.ini tools/owner-review-1dec.php
declare(strict_types=1);
require __DIR__ . '/../app/db.php';

$catId = array_column(q('SELECT slug, id FROM categories')->fetchAll(), 'id', 'slug');
$pid = fn (string $slug) => (int) q('SELECT id FROM products WHERE slug = ?', [$slug])->fetchColumn();
$setCats = function (string $slug, array $cats) use ($pid, $catId) {
    $id = $pid($slug) ?: exit("no product $slug\n");
    q('DELETE FROM product_categories WHERE product_id = ?', [$id]);
    foreach ($cats as $c) q('INSERT INTO product_categories (product_id, category_id) VALUES (?, ?)', [$id, $catId[$c]]);
    echo "$slug -> " . implode(', ', $cats) . "\n";
};

// Not beauty products: bookmark sets and the teacher combo live in Ready Packed Gifts (and Stationery).
foreach (['apple-bookmark-set', 'purple-bookmark-set', 'crayon-bookmark-set', 'cream-floral-bookmark-set',
          'pink-floral-bookmark-set', 'teacher-appreciation-combo'] as $s) {
    $setCats($s, ['ready-packed-gifts', 'stationary-lovers']);
}
// Stationery, not gifts.
$setCats('lollipops', ['stationary-lovers']);
$setCats('daily-planner-set', ['stationary-lovers']);
$setCats('mini-colouring-set', ['stationary-lovers']);

// Off the shop: Valentine's boxes; doubles of masks already on the page; the boxed nail and cuticle oils.
foreach (['valentines-snacks-and-games-box', 'valentines-paint-and-sip-date-box', 'valentines-movie-night-and-pamper-box',
          'valentines-teddy-and-pamper-box', 'valentines-sweetheart-box',
          'coconut-face-mask', 'lip-mask', 'eye-masks', 'nail-oil', 'cuticle-oil'] as $s) {
    q('UPDATE products SET active = 0 WHERE slug = ?', [$s]);
    echo "hidden $s\n";
}

// Prices (Rand, in cents).
q('UPDATE products SET price_cents = 3000, regular_cents = 3000 WHERE slug = ?', ['bath-bomb']);   // plain R30, not a sale
echo "bath-bomb R30\n";
