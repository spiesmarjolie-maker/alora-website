<?php
// Owner's walk-through, 14 Dec 2026. Runs once per database (app/db.php); safe to run again.
return function (PDO $pdo): void {
    // Not sold any more. Hidden, not deleted, so old orders keep their product. Build a Box only lists active products.
    $pdo->exec("UPDATE products SET active = 0, updated_at = datetime('now') WHERE slug IN
        ('miniature-house-painting-kit', 'christmas-miniature-house-kit', 'christmas-paint-your-own-cookie-box', 'christmas-cookie-decorating-kit')");

    $text = $pdo->prepare("UPDATE products SET short_desc = ?, description = ?, updated_at = datetime('now') WHERE slug = ?");
    $text->execute([
        'Outlined sugar cookies, edible paint palette, paintbrushes and instruction card in a gift box. Choose our designs, or add your own picture.',
        '<p>Outlined sugar cookies, edible paint palette, paintbrushes and instruction card in a gift box.</p>'
        . '<p><strong>Want your own picture on the cookies?</strong> Add it above before you put the box in your bag. It should be a <strong>black and white picture</strong> that can be printed onto the cookies. Simple line drawings with clear outlines work best, because you paint inside the lines.</p>',
        'paint-your-own-cookie-box',
    ]);

    // New photos: product => [old path => new path]. Only the photo changes; photos the owner added in admin stay.
    $swap = $pdo->prepare('UPDATE product_images SET path = ? WHERE path = ?');
    foreach (require __DIR__ . '/3-photos.php' as $old => $new) {
        $swap->execute([$new, $old]);
    }
};
