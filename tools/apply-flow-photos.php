<?php
// Web images for tools/apply-flow-photos.py (shop photo + cut-out where there is one).
//   php -c dev/php.ini tools/apply-flow-photos.php
declare(strict_types=1);
require __DIR__ . '/../app/db.php';
require __DIR__ . '/../app/images.php';

foreach (glob(STORAGE . '/enhanced/flow-photos/*.jpg') as $src) {
    $stem = basename($src, '.jpg');
    if (!q('SELECT 1 FROM product_images WHERE path = ?', ["p/$stem"])->fetchColumn()) {
        echo "no product image p/$stem\n";
        continue;
    }
    foreach (glob(PUBLIC_DIR . "/media/p/$stem-*.webp") as $old) {
        if (preg_match('/^' . preg_quote($stem, '/') . '-(cut-)?\d+\.webp$/', basename($old))) unlink($old);
    }
    [$w, $h] = build_webp(STORAGE . "/enhanced/shop/$stem.jpg", "p/$stem");
    if (is_file(STORAGE . "/enhanced/cutout/$stem.png") && filemtime(STORAGE . "/enhanced/cutout/$stem.png") >= filemtime($src)) {
        build_webp(STORAGE . "/enhanced/cutout/$stem.png", "p/$stem-cut");
    }
    q('UPDATE product_images SET width = ?, height = ? WHERE path = ?', [$w, $h, "p/$stem"]);
    echo "$stem\n";
}
