<?php
// Rebuild the shop webps for the Unsorted photos after a re-cut (storage/enhanced/shop/unsorted-u*.jpg).
// Only images: it never adds or renames products (tools/add-unsorted.php would duplicate renamed ones).
//   php -c dev/php.ini tools/rebuild-unsorted-webp.php
declare(strict_types=1);
require __DIR__ . '/../app/db.php';
require __DIR__ . '/../app/images.php';

$n = 0;
foreach (glob(STORAGE . '/enhanced/shop/unsorted-u*.jpg') as $shop) {
    $stem = basename($shop, '.jpg');
    build_webp($shop, "p/$stem");
    $cut = STORAGE . "/enhanced/cutout/$stem.png";
    if (is_file($cut)) {
        build_webp($cut, "p/$stem-cut");
    }
    $n++;
}
echo "$n images rebuilt\n";
