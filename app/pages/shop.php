<?php
// /shop/ and /product-category/{slug}/ with search, sort, in-stock filter and paging.
$cat = null;
if (!empty($m[1])) {
    $cat = q('SELECT * FROM categories WHERE slug = ? AND active = 1', [$m[1]])->fetch() ?: not_found();
}

// Mystery Books: the book has its own page, where the shopper picks language, genre and colour. When other pieces
// are put in this category too, they show as a normal shelf with the book in front.
$books = $cat && $cat['slug'] === 'mystery-books';
if ($books && !products('p.id IN (SELECT product_id FROM product_categories WHERE category_id = ?)', [$cat['id']], 'p.id', 1)) {
    redirect('/blind-date-with-a-book/');
}

$where = ['1'];
$args = [];
if ($cat) {
    $where[] = 'p.id IN (SELECT product_id FROM product_categories WHERE category_id = ?)';
    $args[] = $cat['id'];
}
$search = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 80);
if (!empty($_GET['instock'])) {
    $where[] = '(p.stock_qty IS NULL OR p.stock_qty > 0)';
}
$sorts = [
    'new' => 'p.id DESC',
    'low' => 'p.price_cents ASC, p.id DESC',
    'high' => 'p.price_cents DESC, p.id DESC',
    'az' => 'p.name COLLATE NOCASE ASC',
];
// A category shows the same type of product together (app/shelf.php), unless the shopper picks another order.
require_once APP . '/shelf.php';
$byType = $cat && $search === '' && isset(SHELF[$cat['slug']]);
$sort = array_key_exists($_GET['sort'] ?? '', $sorts) ? $_GET['sort'] : ($byType ? 'type' : 'new');

// The Unsorted category holds new pieces that are not priced yet ("Price coming soon"), listed 001, 002, … in order.
$unsorted = $cat && $cat['slug'] === 'unsorted';
$order = $unsorted && $sort === 'new' ? 'p.id ASC' : ($sorts[$sort] ?? $sorts['new']);
if ($search !== '') {
    // Best matches first; another sort (price, A-Z) re-orders the matches, in-stock pieces still first.
    require_once APP . '/search.php';
    $all = search_products($search, implode(' AND ', $where), $args, $unsorted);
    $key = ['low' => fn ($p) => $p['price_cents'], 'high' => fn ($p) => -$p['price_cents'], 'az' => fn ($p) => mb_strtolower($p['name'])][$sort] ?? null;
    if ($key) usort($all, fn ($a, $b) => [in_stock($b), $key($a)] <=> [in_stock($a), $key($b)]);
} else {
    $all = products(implode(' AND ', $where), $args, '(p.stock_qty IS NULL OR p.stock_qty > 0) DESC, ' . $order, 1000, false, $unsorted);
    if ($cat && $cat['slug'] === 'creative-corner') {       // the DIY pieces belong here too (owner, 26 Dec 2026)
        $diy = products(implode(' AND ', $where) . " AND p.slug IN ('" . implode("','", array_keys(DIY_PLACES)) . "')", $args, 'p.id', 20, true);
        $all = array_merge($all, $diy);
        $by = ['new' => fn ($p) => -$p['id'], 'low' => fn ($p) => $p['price_cents'], 'high' => fn ($p) => -$p['price_cents'], 'az' => fn ($p) => mb_strtolower($p['name'])][$sort] ?? null;
        if ($by) usort($all, fn ($a, $b) => [in_stock($b), $by($a)] <=> [in_stock($a), $by($b)]);
    }
    if ($books) $all = array_merge(products("p.slug = 'blind-date-book'", [], 'p.id', 1, true, true), $all);
    if ($sort === 'type') $all = shelf_sort($cat['slug'], $all);
}
$per = 24;
$pages = max(1, (int) ceil(count($all) / $per));
$page = min($pages, max(1, (int) ($_GET['page'] ?? 1)));

view('shop', [
    'title' => $cat ? $cat['name'] : ($search !== '' ? "Search: $search" : 'Shop all'),
    'description' => $cat ? "Shop {$cat['name']} at Alora: where dreams meet light." : 'Shop all Alora gifts, jewellery, nails, pamper and home pieces.',
    'cat' => $cat,
    'cats' => array_filter(categories(), fn ($c) => $c['n'] > 0),
    'items' => array_slice($all, ($page - 1) * $per, $per),
    'total' => count($all),
    'page' => $page,
    'pages' => $pages,
    'search' => $search,
    'sort' => $sort,
    'byType' => $byType,
]);
