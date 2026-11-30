<?php
// Mystery Scoop photo (made in Google Flow from real shop products): storage/enhanced/flow/mystery-scoop.png -> /media/p/mystery-scoop
//   php -c dev/php.ini tools/apply-mystery-scoop.php
declare(strict_types=1);
require __DIR__ . '/../app/db.php';
require __DIR__ . '/../app/images.php';

$src = STORAGE . '/enhanced/flow/mystery-scoop.png';
$id = (int) q("SELECT id FROM products WHERE slug = 'mystery-scoop'")->fetchColumn() ?: exit("no mystery-scoop product\n");
foreach (glob(PUBLIC_DIR . '/media/p/mystery-scoop-*.webp') as $old) {
    unlink($old);
}
[$w, $h] = build_webp($src, 'p/mystery-scoop');
q('DELETE FROM product_images WHERE product_id = ?', [$id]);
q('INSERT INTO product_images (product_id, original, path, alt, width, height, sort) VALUES (?,?,?,?,?,?,0)',
    [$id, 'mystery-scoop.png', 'p/mystery-scoop', 'A gold scoop full of surprise gifts', $w, $h]);
echo "mystery-scoop $w x $h\n";
