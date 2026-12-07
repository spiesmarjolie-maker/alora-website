<?php
// Owner's own kit photos (Pictures\Alora Products, WhatsApp 23 Nov) replace the poster-made kit pictures (owner, 7 Dec).
// Kits with no photo of hers: natural re-shoots made in Google Flow, 7 Dec (storage/enhanced/flow-7dec, owner asked for Flow).
// Sources: storage/originals/kits-real/{image stem}.jpg  ->  public/media/p/{stem}-*.webp (same paths, so nothing else changes).
//   php -c dev/php.ini tools/apply-real-kit-photos.php
declare(strict_types=1);
require __DIR__ . '/../app/db.php';
require __DIR__ . '/../app/images.php';

foreach (array_merge(glob(STORAGE . '/originals/kits-real/*.jpg'), glob(STORAGE . '/enhanced/flow-7dec/*.jpg')) as $src) {
    $stem = basename($src, '.jpg');
    foreach (glob(PUBLIC_DIR . "/media/p/$stem-cut-*.webp") as $old) unlink($old);   // no stale cut-out of the old picture
    build_webp($src, "p/$stem");
    echo "$stem\n";
}
// Keep the stored size in step with the new picture.
foreach (array_merge(glob(STORAGE . '/originals/kits-real/*.jpg'), glob(STORAGE . '/enhanced/flow-7dec/*.jpg')) as $src) {
    [$w, $h] = getimagesize($src);
    q('UPDATE product_images SET width = ?, height = ? WHERE path = ?', [$w, $h, 'p/' . basename($src, '.jpg')]);
}
