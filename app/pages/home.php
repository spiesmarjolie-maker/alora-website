<?php
// Home: the scroll film, then the shop sections. The landing page shows hand-picked, prettiest pieces
// (chosen from every product photo on 1 Dec 2026); anything sold out or missing falls back to the newest in its category.
$pick = fn (string $cat, int $n) => products(
    'p.id IN (SELECT product_id FROM product_categories pc JOIN categories c ON c.id = pc.category_id WHERE c.slug = ?)
     AND (p.stock_qty IS NULL OR p.stock_qty > 0)', [$cat], 'p.id DESC', $n);
$hasCut = fn ($p) => $p['image'] && is_file(PUBLIC_DIR . "/media/{$p['image']}-cut-600.webp");

// The chosen products in the given order (only those in stock).
$chosen = function (array $slugs) {
    if (!$slugs) return [];
    $rows = products('p.slug IN (' . implode(',', array_fill(0, count($slugs), '?')) . ') AND (p.stock_qty IS NULL OR p.stock_qty > 0)',
        $slugs, 'p.id DESC', count($slugs));
    usort($rows, fn ($a, $b) => array_search($a['slug'], $slugs) <=> array_search($b['slug'], $slugs));
    return $rows;
};
// Chosen pieces first, topped up from the category (clean cut-outs only) when one is sold out.
$curated = function (array $slugs, string $cat, int $n, bool $cutOnly = true) use ($chosen, $pick, $hasCut) {
    $list = array_values(array_filter($chosen($slugs), fn ($p) => !$cutOnly || $hasCut($p)));
    foreach ($pick($cat, 30) as $p) {
        if (count($list) >= $n) break;
        if ((!$cutOnly || $hasCut($p)) && !in_array($p['id'], array_column($list, 'id'), true)) $list[] = $p;
    }
    return array_slice($list, 0, $n);
};

// New in: eight pretty pieces across the whole shop, all on the same clean cut-out look.
$newIn = $chosen(['crystal-gold', 'blue-glass-floral-tumbler', 'majestic-blend', 'in-the-stars-2ml',
    'silver-glitter-fruit-of-the-spirit-bookmark', 'assorted-small-soaps', 'floral-pearl-hair-clips', 'pearl-budd']);
$newIn = array_values(array_filter($newIn, $hasCut));
foreach (categories() as $c) {
    foreach ($pick($c['slug'], 12) as $p) {
        if (count($newIn) >= 8) break 2;
        if ($hasCut($p) && !in_array($p['id'], array_column($newIn, 'id'), true)) { $newIn[] = $p; break; }
    }
}

// Ready packed gifts: chosen sets (the first one is the big picture).
$gifts = $curated(['orange-senorita-tumbler-scrunchie-and-bookmark-combo', 'pink-spa-set',
    'coffee-with-jesus-proverbs-31-30', 'teacher-appreciation-combo'], 'ready-packed-gifts', 4, false);

view('home', [
    'title' => setting('shop_name') . ', ' . setting('tagline'),
    'description' => 'Alora: where dreams meet light. Gifts, jewellery, press-on nails, pamper treats and personalised pieces. Shop online or order on WhatsApp.',
    // Colours stay close to gold, ivory and green, never pink (owner 14 Dec).
    // The film only shows clean cut-outs (no backgrounds or packaging floating in the light).
    'film' => [
        'jewellery' => $curated(['golden-flower', 'white-petal-pearl'], 'accessories', 2),
        'nails' => $curated(['creamy-pollen-power', 'greek-gold', 'culture-gold'], 'nails', 1),
        'home' => $curated(['orange-yellow-and-blue-floral-tumbler'], 'home-glow', 1),
        'bath' => $curated(['medium-heart-hand-soaps', 'hexagon-bath-salts'], 'bath-body', 1),
        'book' => $curated(['bath-bomb'], 'bath-body', 1),
        'pens' => $curated(['gold-baby-chick-bookmark', 'random-bible-verse-design-plastic-bookmark'], 'stationary-lovers', 1),
        'gift' => $curated(['purple-floral-tumbler-and-hairclip'], 'ready-packed-gifts', 1),
    ],
    'cats' => array_filter(categories(), fn ($c) => $c['n'] > 0),
    'newIn' => array_slice($newIn, 0, 8),
    'gifts' => $gifts,
    // Pieces that pop up on the satin while it is still flowing at the end of the film (owner 2 Dec).
    'shelf' => $curated(['pink-glass-floral-tumbler', 'gold-n-turquoise-bud', 'velvet-petals-fantasy-2ml', 'green-glitter-frog-bookmark'], 'home-glow', 4),
    'dark' => true,
]);
