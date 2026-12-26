<?php
// /search/suggest/?q=... : quick results while typing in the header search (JSON). Up to 6 pieces,
// matching categories and the shop's own pages (Teachers Box, Build a Box, DIY ...), and the total.
require_once APP . '/search.php';

$q = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 80);
$out = ['q' => $q, 'total' => 0, 'items' => [], 'links' => []];

if (mb_strlen($q) >= 2) {
    $all = search_products($q);
    $out['total'] = count($all);
    foreach (array_slice($all, 0, 6) as $p) {
        $out['items'][] = [
            'name' => $p['name'],
            'url' => '/product/' . $p['slug'] . '/',
            'img' => $p['image'] ? '/media/' . $p['image'] . '-600.webp' : '',
            'price' => money((int) $p['price_cents']),
            'out' => !in_stock($p),
        ];
    }
    // Categories and the made-for-you pages whose name or keywords match a typed word.
    $pages = [
        ['Teachers Box', '/teachers-box/', 'teacher teachers box personalised stationery juffrou school class gift'],
        ['Build a Box', '/build-a-box/', 'build box gift hamper own choose pick'],
        ['Mystery Scoop', '/mystery-scoop/', 'mystery scoop surprise'],
        ['DIY paint your own', '/diy/', 'diy paint plaster flower succulent teddy letter house church craft kids'],
        ['Personalised gifts', '/personalised/', 'personalised personalized custom name own design tumbler mug cookie keychain'],
        ['Digital downloads (PDF)', '/product-category/digital-downloads/', 'pdf printable download digital worksheet workbook colouring'],
    ];
    $pages[] = ['Book an event', '/events/', 'event events sip and paint party parties workshop baby shower bridal shower kitchen tea birthday team building'];
    if (book_on_sale()) $pages[] = ['Blind Date with a Book', '/blind-date-with-a-book/', 'blind date book books mystery reading read novel genre romance thriller fantasy'];
    // Everyday words for each category, so "earrings" also offers Jewellery & Keychains.
    $catWords = [
        'accessories' => 'jewellery jewelry earring hoop stud bracelet necklace keychain accessory accessories adornments',
        'bath-body' => 'beauty pamper spa bath soap salt bomb lip gloss oil perfume scent mask eyelash lash makeup brush cream mirror hair clip claw scrunchie bow',
        'christian-girlies' => 'christian faith bible scripture verse jesus god journaling',
        'creative-corner' => 'creative craft kit paint painting diy art cookie decorating',
        'home-glow' => 'home tumbler cup glass mug candle decor',
        'nails' => 'nail press-on presson manicure cuticle',
        'ready-packed-gifts' => 'gift gifts hamper set combo box present ready',
        'stationary-lovers' => 'stationery stationary pen pencil bookmark notebook journal highlighter sticky note washi school',
    ];
    foreach (array_filter(categories(), fn ($c) => $c['n'] > 0 && $c['slug'] !== 'digital-downloads') as $c) {
        $pages[] = [$c['name'], '/product-category/' . $c['slug'] . '/', ($catWords[$c['slug']] ?? '') . ' ' . ($c['description'] ?? '')];
    }
    foreach ($pages as [$name, $url, $words]) {
        $text = search_norm($name . ' ' . $words);
        foreach (search_terms($q) as $forms) {
            if (search_hit($text, $forms)) { $out['links'][] = ['name' => $name, 'url' => $url]; break; }
        }
    }
    $out['links'] = array_slice($out['links'], 0, 4);
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=300');
echo json_encode($out, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
