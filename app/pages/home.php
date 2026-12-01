<?php
// Home: the scroll film, then the shop sections. Film pieces use real products from these categories.
$pick = fn (string $cat, int $n) => products(
    'p.id IN (SELECT product_id FROM product_categories pc JOIN categories c ON c.id = pc.category_id WHERE c.slug = ?)
     AND (p.stock_qty IS NULL OR p.stock_qty > 0)', [$cat], 'p.id DESC', $n);

// The film only shows products that have a clean cut-out (no backgrounds or packaging floating in the light).
$cut = fn (string $cat, int $n) => array_slice(array_values(array_filter($pick($cat, 30),
    fn ($p) => $p['image'] && is_file(PUBLIC_DIR . "/media/{$p['image']}-cut-600.webp"))), 0, $n);

// New in: the newest pieces, but one per category at a time so the row shows the whole shop, not eight of one kind.
$newIn = [];
$byCat = [];
foreach (categories() as $c) {
    // Only pieces with a clean cut-out photo, so the row looks like one set (no framed box photos).
    $byCat[] = array_values(array_filter($pick($c['slug'], 12),
        fn ($p) => $p['image'] && is_file(PUBLIC_DIR . "/media/{$p['image']}-cut-600.webp")));
}
for ($round = 0; count($newIn) < 8 && $round < 6; $round++) {
    foreach ($byCat as $list) {
        $p = $list[$round] ?? null;
        $base = $p ? preg_replace('/\s+(\d+|v\d+)$/i', '', $p['name']) : '';                     // "Nurse Cup 4" -> "Nurse Cup"
        $kind = strtolower((string) preg_replace('/^.*\s/', '', $base));                             // "Bookmark Set" -> "set"
        $first = 'first:' . strtolower(strtok($base, ' '));                                         // "Bible ..." once
        if ($p && !isset($newIn[$p['id']]) && !isset($kinds[$kind]) && !isset($kinds[$first]) && count($newIn) < 8) {
            $newIn[$p['id']] = $p;
            $kinds[$kind] = $kinds[$first] = true;
        }
    }
}

// Ready packed gifts: chosen sets first (the first one is the big picture), then the newest others.
$giftSlugs = ['orange-senorita-tumbler-scrunchie-and-bookmark-combo', 'pink-spa-set', 'coffee-with-jesus-proverbs-31-30', 'teacher-appreciation-combo'];
$gifts = products('p.slug IN (' . implode(',', array_fill(0, count($giftSlugs), '?')) . ') AND (p.stock_qty IS NULL OR p.stock_qty > 0)',
    $giftSlugs, 'p.id DESC', 4);
usort($gifts, fn ($a, $b) => array_search($a['slug'], $giftSlugs) <=> array_search($b['slug'], $giftSlugs));
if (count($gifts) < 4) {
    $gifts = array_merge($gifts, array_slice(array_filter($pick('ready-packed-gifts', 12),
        fn ($p) => !in_array($p['slug'], $giftSlugs, true)), 0, 4 - count($gifts)));
}

view('home', [
    'title' => setting('shop_name') . ', ' . setting('tagline'),
    'description' => 'Alora: where dreams meet light. Gifts, jewellery, press-on nails, pamper treats and personalised pieces. Shop online or order on WhatsApp.',
    'film' => [
        'jewellery' => $cut('accessories', 2),
        'nails' => $cut('nails', 1),
        'home' => $cut('home-glow', 1),
        'bath' => $cut('bath-body', 1),
        'book' => $cut('stationary-lovers', 1),
        'gift' => $cut('ready-packed-gifts', 1),
    ],
    'cats' => array_filter(categories(), fn ($c) => $c['n'] > 0),
    'newIn' => array_values($newIn),
    'gifts' => $gifts,
    'dark' => true,
]);
