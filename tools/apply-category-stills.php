<?php
// Home page category cards use the matching product pictures from tools/category-stills.py.
//   php -c dev/php.ini tools/apply-category-stills.php
declare(strict_types=1);
require __DIR__ . '/../app/db.php';
require __DIR__ . '/../app/images.php';

foreach (glob(STORAGE . '/enhanced/cats/*.jpg') as $src) {
    $slug = basename($src, '.jpg');
    foreach (glob(PUBLIC_DIR . "/media/c/$slug-still-*.webp") as $old) {
        unlink($old);
    }
    build_webp($src, "c/$slug-still");
    q('UPDATE categories SET image = ? WHERE slug = ?', ["c/$slug-still", $slug]);
    echo "$slug\n";
}
