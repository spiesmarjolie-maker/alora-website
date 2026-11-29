<?php
declare(strict_types=1);
/**
 * Second pass over the 29 Nov batch (after Antigravity's poster products), 29 Nov 2026 evening:
 *  - Valentine's boxes (Unsorted 020-024): named, R450 each (owner's collage), "what's in the box", Ready Packed Gifts.
 *  - Sets still waiting for a name/price get a "what's included" list.
 *  - Cup wraps: main photo is the wrap on a glass (tools/wrap-mockup.py, tools/nurse-jars.py), sheet photo second.
 *  - Teacher Marking Kit uses the real photo (Unsorted 019) instead of the poster.
 *  - Rebuilds the web images of every poster / Teachers Box picture (tools/poster-objects.py).
 *   php -c dev/php.ini tools/fix-unsorted.php
 */
require __DIR__ . '/../app/db.php';
require __DIR__ . '/../app/images.php';

$backup = STORAGE . '/alora.before-fix-unsorted.sqlite';
if (!is_file($backup)) {
    copy(STORAGE . '/alora.sqlite', $backup);
}
$catId = fn (string $slug) => (int) q('SELECT id FROM categories WHERE slug = ?', [$slug])->fetchColumn();
$pid = fn (string $slug) => (int) q('SELECT id FROM products WHERE slug = ?', [$slug])->fetchColumn();
$list = fn (string $intro, array $items) => '<p>' . htmlspecialchars($intro, ENT_QUOTES) . '</p><ul><li>'
    . implode('</li><li>', array_map(fn ($i) => htmlspecialchars($i, ENT_QUOTES), $items)) . '</li></ul>';

/** Replace a product's photos with the given shop stems (first = main). */
function set_photos(int $id, array $stems, string $alt): void
{
    q('DELETE FROM product_images WHERE product_id = ?', [$id]);
    foreach ($stems as $sort => $stem) {
        $shop = STORAGE . "/enhanced/shop/$stem.jpg";
        if (!is_file($shop)) {
            echo "  ! missing $shop\n";
            continue;
        }
        [$w, $h] = build_webp($shop, "p/$stem");
        if (is_file(STORAGE . "/enhanced/cutout/$stem.png")) {
            build_webp(STORAGE . "/enhanced/cutout/$stem.png", "p/$stem-cut");
        }
        q('INSERT INTO product_images (product_id, original, path, alt, width, height, sort) VALUES (?,?,?,?,?,?,?)',
            [$id, "$stem.jpg", "p/$stem", $alt, $w, $h, $sort]);
    }
}

// 1. Valentine's boxes --------------------------------------------------------------------------------------------
$box = 'XOXO gift box with red lid and ribbon';
$valentines = [
    20 => ["valentines-snacks-and-games-box", "Valentine's Snacks & Games Box", [$box, '2 Sparletta Sparberry cans',
        'Forage & Feast 12 milk chocolate assortment', '2 mini Pringles', "Valentine's activity sheets (colouring, word search, find-and-count)",
        'Twist-up crayons', 'Pencils, eraser and sharpener', 'Love note scroll']],
    21 => ["valentines-paint-and-sip-date-box", "Valentine's Paint & Sip Date Box", [$box, '2 champagne flutes',
        '2 J.C. Le Roux La Fleurette cans', '2 mini canvases with easels', 'Paint pots and paintbrushes', '"Prompts to try" painting ideas card',
        'Question cards for the two of you', '2 packets of pretzels', 'Chocolates']],
    22 => ["valentines-movie-night-and-pamper-box", "Valentine's Movie Night & Pamper Box", [$box, '2 Sparletta Sparberry cans',
        'Forage & Feast 12 milk chocolate assortment', "2 Tait's extra butter microwave popcorn", 'Kiss Beauty foot masks',
        'Kiss Beauty paw hand masks', 'Karite rose serum face mask', 'Strawberry lip mask', 'Eye mask']],
    23 => ["valentines-teddy-and-pamper-box", "Valentine's Teddy & Pamper Box", [$box, "Happy Valentine's Day foil balloon",
        '"I love you" teddy bear', 'Heart box of chocolate balls', 'Mini Pringles', 'Sparletta Sparberry can', 'Bath bomb',
        'Strawberry lip mask', 'Eye mask', 'Face sheet mask', 'Foot mask', 'Paw hand mask', '"Be my Valentine" card']],
    24 => ["valentines-sweetheart-box", "Valentine's Sweetheart Box", [$box, "Happy Valentine's Day foil balloon",
        '"I love you" teddy bear', 'Forage & Feast 12 milk chocolate assortment', 'Mini Pringles', 'Sparletta Sparberry can',
        'Bath bomb', 'Kiss Beauty foot mask', 'Paw hand mask', 'Karite rose serum face mask', 'Strawberry lip mask', 'Eye mask',
        "Happy Valentine's Day card and love notes"]],
];
$gifts = $catId('ready-packed-gifts');
$unsorted = $catId('unsorted');
foreach ($valentines as $u => [$slug, $name, $items]) {
    $id = $pid(sprintf('new-%03d', $u)) ?: $pid($slug);
    $desc = $list('A ready-packed Valentine\'s gift box. What\'s in the box:', $items);
    q('UPDATE products SET slug = ?, name = ?, short_desc = ?, description = ?, price_cents = 45000, regular_cents = 45000 WHERE id = ?',
        [$slug, $name, "A ready-packed Valentine's gift box with " . count($items) . ' goodies.', $desc, $id]);
    q('DELETE FROM product_categories WHERE product_id = ?', [$id]);
    q('INSERT INTO product_categories (product_id, category_id) VALUES (?, ?)', [$id, $gifts]);
    q('UPDATE product_images SET alt = ? WHERE product_id = ?', [$name, $id]);
    echo "Valentine $u -> $name R450\n";
}

// 2. "What's included" for the sets still waiting for a name and price -----------------------------------------
$lipSet = ['Strawberry lip mask', 'Black Pearl & Caviar eye masks (2)', 'Cherry blossom sleeping mask', 'Pink Deli Accent highlighter',
    'Pink 4-colour pen', 'Mechanical pencil', 'Weibo eraser', 'Neon arrow page flags with ruler', 'Pink claw clip', 'Little purple jar'];
$headband = fn (string $c) => ["Fluffy $c bow spa headband", "Matching $c wristbands", 'Silicone scalp massager brush', 'Flower claw clip'];
$sets = [
    15 => ['Colouring set:', ['Casbe 12 colouring pencils in a tube', 'Mini twist-up crayons (12 colours)']],
    16 => ['Planner set:', ['Floral daily planner pad', 'Matching floral to-do list pad']],
    72 => ['Pink spa set:', $headband('pink')],
    73 => ['Mint spa set:', $headband('mint')],
    74 => ['Yellow spa set:', $headband('yellow')],
    75 => ['Lilac spa set:', $headband('lilac')],
    85 => ['In a clear zip pouch:', ['6 lollipop lip balms in pastel colours', 'Clear zip pouch with ring pull']],
    88 => ['Faith stationery set:', ['Pink note book', 'Pink Deli Accent highlighter', 'Pencil', 'Pink beaded pen',
        '"Cast all your anxiety on Him" (1 Peter 5:7) bookmark', 'Pencil sharpener', 'Peach lip gloss',
        'Scripture stickers ("Grateful, thankful, blessed", "Jesus" and more)']],
    89 => ['Mint pamper set:', ['Love My Face spa headband and scalp massager set', 'Sadoer eye mask', 'Kiss Beauty cucumber face mask',
        'Lip mask', 'Bath bomb', 'Lip oil', 'Pocket perfume']],
    90 => ['Lilac pamper set:', ['Love My Face spa headband, scalp massager and claw clip', 'Kiss Beauty foot mask', 'Kiss Beauty paw hand mask',
        'Heart bath bomb', 'Blackhead nose patch', 'Sleeping mask', 'Strawberry lip mask', 'Eye mask', 'Lip gloss', '"Charming Berry" pocket perfume']],
    91 => ['Bible study set:', ['"4 Bible Study Methods" card', 'SOAP Bible study sheets', 'Verse mapping sheets', 'Scripture journaling cards',
        'Neon page flags', 'Pens and highlighter', 'Scripture stickers', 'Bookmark', 'Washi tape', '"Island Cream Macaroon" pocket perfume']],
    99 => ['In a clear zip pouch:', ['24K gold serum', 'Mini perfume', 'Small cream jar', 'Dropper oil', 'Heart claw clip']],
    100 => ['Devotional set:', ['"Shine Like the Star" notebook', '"In the Presence of God" 366 devotions (Izak de Villiers)',
        'Deli Accent highlighter', 'Pen and mechanical pencil', 'Neon arrow page flags', 'Eraser']],
    101 => ['Afrikaans devotional set:', ['"Shine Like the Star" notebook', '"In die Teenwoordigheid van God" 366 oordenkings (Izak de Villiers)',
        'Deli Accent highlighter', 'Pen and mechanical pencil', 'Neon arrow page flags', 'Eraser']],
    102 => ['Devotional set:', ['"Faith, Hope, Love" (1 Corinthians 13:13) floral zip pouch', '"Hope for Each Morning" 366 devotions (Joanna Teigen)',
        'Note book', 'Neon arrow page flags', 'Pens and pencil', 'Popsicle highlighter', 'Eraser', '"Be still and know" coaster',
        'Cross bookmark', 'Floral keyring']],
    103 => ['Afrikaans devotional set:', ['"With God all things are possible" floral zip pouch', '"Hoop vir elke more" 366 oordenkings (Joanna Teigen)',
        'Note book', 'Neon arrow page flags', 'Pens', 'Popsicle highlighter', '"I am the Lord who heals you" coaster', 'Cross bookmark', 'Floral keyring']],
    114 => ['Pamper and stationery set:', array_merge($lipSet, ['Pink floral bookmark with tassel'])],
    115 => ['Pamper and stationery set:', $lipSet],
    117 => ['Pamper and stationery set:', array_merge($lipSet, ['White floral bookmark with tassel'])],
    119 => ['Pamper and stationery set:', array_merge($lipSet, ['Pink 20 cm ruler', 'Mini stapler with 12 boxes of staples'])],
    120 => ['Pamper and stationery set:', array_merge($lipSet, ['Crayon print bookmark with tassel'])],
    122 => ['Pamper and stationery set:', array_merge($lipSet, ['Bow print bookmark with tassel'])],
    123 => ['Pamper and stationery set:', array_merge($lipSet, ['Fruit print bookmark with tassel'])],
];
foreach ($sets as $u => [$intro, $items]) {
    $id = $pid(sprintf('new-%03d', $u));
    if ($id) {
        q('UPDATE products SET description = ? WHERE id = ?', [$list($intro . " what's included", $items), $id]);
    }
}
echo count($sets) . " sets described\n";

// 3. Cup wraps on a glass --------------------------------------------------------------------------------------
$wrapDesc = '<p>UV DTF cup wrap for a 16 oz glass can tumbler: peel and press on, no heat needed.</p>'
    . '<p>The first photo shows the wrap on a glass so you can see how it looks; the glass is not included.</p>';
$man = json_decode(file_get_contents(STORAGE . '/unsorted-src/manifest.json'), true);
foreach ([7, 8, 9, 10, 11, 12, 13, 14, 25, 26, 27, 28, 29, 30, 31, 32, 33, 34, 35, 36, 37] as $u) {
    $num = sprintf('%03d', $u);
    $id = $pid("new-$num");
    if (!$id) {
        continue;
    }
    $stems = ["wrap-u$num"];
    foreach ($man[$u - 1]['photos'] as $ph) {
        $stems[] = 'unsorted-' . $ph['stem'];
    }
    set_photos($id, $stems, (string) q('SELECT name FROM products WHERE id = ?', [$id])->fetchColumn());
    q('UPDATE products SET description = ? WHERE id = ?', [$wrapDesc, $id]);
}
// The photo of four nurse glasses (Unsorted 116) is now the main photo of wraps 34-37.
q("UPDATE products SET active = 0 WHERE slug = 'new-116'");
q("DELETE FROM product_categories WHERE product_id = (SELECT id FROM products WHERE slug = 'new-116')");
echo "Wraps on glasses done\n";

// 4. Teacher Marking Kit: the real photo, background removed --------------------------------------------------
set_photos($pid('teacher-marking-kit'), ['unsorted-u019-1'], 'Teacher Marking Kit');

// 5. Rebuild web images of the poster / Teachers Box pictures (new object-only versions) ------------------------
foreach (glob(STORAGE . '/enhanced/shop/{diy,xmas,poster,tb}-*.jpg', GLOB_BRACE) as $shop) {
    $stem = basename($shop, '.jpg');
    if (preg_match('/^diy-(\d\d-|paints)/', $stem)) {
        continue;                                              // DIY page pieces: unchanged
    }
    build_webp($shop, "p/$stem");
    if (is_file(STORAGE . "/enhanced/cutout/$stem.png")) {
        build_webp(STORAGE . "/enhanced/cutout/$stem.png", "p/$stem-cut");
    }
    echo "rebuilt $stem\n";
}
echo "Done.\n";
