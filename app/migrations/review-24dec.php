<?php
// Owner's iPad review, 24 Dec 2026. Runs once per database (app/db.php); safe to run again.
return function (PDO $pdo): void {
    $run = function (string $sql, array $a = []) use ($pdo) { $st = $pdo->prepare($sql); $st->execute($a); return $st; };
    $now = "updated_at = datetime('now')";

    // Prices.
    $prices = ['teacher-appreciation-combo' => 8000, 'teacher-marking-kit' => 25000, 'mini-colouring-set' => 6000];
    foreach (['pink-floral', 'cream-floral', 'crayon', 'purple', 'apple'] as $k) $prices["$k-bookmark-set"] = 10000;
    $prices['bookmark-set'] = 10000;
    foreach ($prices as $slug => $c) $run("UPDATE products SET price_cents = ?, regular_cents = ?, $now WHERE slug = ?", [$c, $c, $slug]);

    // Not sold any more. Hidden, not deleted, so old orders keep their product. Old links lead to the nearest thing.
    foreach (['tumbler-straw-caps' => '/product-category/home-glow/', 'diy-canvas-painting-kit' => '/product/paint-a-picture/',
        'paint-your-plant-kit' => '/product/paint-a-pot-kit/'] as $slug => $to) {
        $run("UPDATE products SET active = 0, $now WHERE slug = ?", [$slug]);
        $run('INSERT OR REPLACE INTO redirects (old_path, new_path) VALUES (?, ?)', ["/product/$slug/", $to]);
    }

    // Four spa sets become one with a colour choice and a photo of each colour. The pink one carries on as the Spa Set.
    $id = $run("SELECT id FROM products WHERE slug = 'pink-spa-set'")->fetchColumn();
    if ($id && !$run("SELECT 1 FROM products WHERE slug = 'spa-set'")->fetchColumn()) {
        $colours = ['Pink' => 'pink', 'Blue' => 'blue', 'Yellow' => 'yellow', 'Purple' => 'purple'];
        $stock = 0;
        $sort = 0;
        foreach ($colours as $c => $k) {
            $p = $run('SELECT id, stock_qty FROM products WHERE slug = ?', ["$k-spa-set"])->fetch(PDO::FETCH_ASSOC);
            if (!$p) { unset($colours[$c]); continue; }
            $stock = $stock === null || $p['stock_qty'] === null ? null : $stock + (int) $p['stock_qty'];
            $alt = "Spa Set – $c";
            if ($k === 'pink') {
                $run('UPDATE product_images SET alt = ?, sort = ? WHERE product_id = ?', [$alt, $sort++, $id]);
            } else {
                $run('INSERT INTO product_images (product_id, original, path, alt, width, height, sort)
                      SELECT ?, original, path, ?, width, height, ? FROM product_images WHERE product_id = ? ORDER BY sort LIMIT 1', [$id, $alt, $sort++, $p['id']]);
                $run("UPDATE products SET active = 0, $now WHERE id = ?", [$p['id']]);
            }
            $run('INSERT OR REPLACE INTO redirects (old_path, new_path) VALUES (?, ?)', ["/product/$k-spa-set/", '/product/spa-set/']);
        }
        $run("UPDATE products SET slug = 'spa-set', name = 'Spa Set', options = ?, stock_qty = ?, description = ?, $now WHERE id = ?", [
            json_encode(array_keys($colours)), $stock,
            '<p>Spa set: what&#039;s included</p><ul><li>Fluffy bow spa headband</li><li>Matching wristbands</li><li>Silicone scalp massager brush</li><li>Flower claw clip</li></ul><p>Choose pink, blue, yellow or purple.</p>', $id]);
    }

    // Pick up: arranged on WhatsApp (app/pages/checkout.php). The address is never on the site.
    if (!in_array('collect', $pdo->query('PRAGMA table_info(shipping_methods)')->fetchAll(PDO::FETCH_COLUMN, 1), true)) {
        $pdo->exec('ALTER TABLE shipping_methods ADD COLUMN collect INTEGER NOT NULL DEFAULT 0');
    }
    if (!$pdo->query('SELECT 1 FROM shipping_methods WHERE collect = 1')->fetchColumn()) {
        $pdo->exec("INSERT INTO shipping_methods (name, description, price_cents, needs_address, active, sort, collect)
                    VALUES ('Pick up yourself', 'Arrange a time with us on WhatsApp', 0, 0, 1, 3, 1)");
    }

    // Photos on ivory: old path => new path. Photos the owner added in admin stay.
    foreach (require __DIR__ . '/review-24dec-photos.php' as $old => $new) {
        $run('UPDATE product_images SET path = ? WHERE path = ?', [$new, $old]);
    }
};
