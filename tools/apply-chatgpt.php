<?php
// Web images for the ChatGPT-cleaned photos made by tools/apply-chatgpt.py (shop photo + Build a Box cut-out).
//   php -c dev/php.ini tools/apply-chatgpt.php
declare(strict_types=1);
require __DIR__ . '/../app/db.php';
require __DIR__ . '/../app/images.php';

foreach (glob(STORAGE . '/enhanced/chatgpt/*.png') as $keep) {
    $stem = basename($keep, '.png');
    if (!preg_match('/^(unsorted-u\d{3}-1|[a-z0-9-]+)$/', $stem) || !is_file(STORAGE . "/enhanced/shop/$stem.jpg")) {
        continue;
    }
    if (!q('SELECT 1 FROM product_images WHERE path = ?', ["p/$stem"])->fetchColumn()) {
        continue;                                          // older ChatGPT files (numbered) are not product stems
    }
    foreach (glob(PUBLIC_DIR . "/media/p/$stem-*.webp") as $old) {
        if (preg_match('/^' . preg_quote($stem, '/') . '-(cut-)?\d+\.webp$/', basename($old))) {
            unlink($old);                                  // build_webp skips files newer than the source
        }                                                  // (not "bollywood-brown-2-*" when doing "bollywood-brown")
    }
    [$w, $h] = build_webp(STORAGE . "/enhanced/shop/$stem.jpg", "p/$stem");
    build_webp(STORAGE . "/enhanced/cutout/$stem.png", "p/$stem-cut");
    q('UPDATE product_images SET width = ?, height = ? WHERE path = ?', [$w, $h, "p/$stem"]);
    echo "$stem\n";
}
