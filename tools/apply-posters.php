<?php
declare(strict_types=1);
/**
 * Apply separated poster products, Teachers Box Combo 1 & Combo 2 + painted lids,
 * Coffee with Jesus Combos (092-097 -> R120), Notes to God Combos (098 + 005 -> R150),
 * Study Essential Set (001 -> R280), Teacher Marking Kit (019 -> R350),
 * Christmas DIY Kits (118 -> 4 kits) and Everyday DIY Creative Kits (121 -> 9 kits).
 * Deactivates duplicate poster entries (002, 003, 004, 006).
 *
 *   php -c dev/php.ini tools/apply-posters.php
 */
require __DIR__ . '/../app/db.php';
require __DIR__ . '/../app/images.php';

$backup = STORAGE . '/alora.before-posters.sqlite';
if (!is_file($backup)) {
    copy(STORAGE . '/alora.sqlite', $backup);
    echo "Backed up SQLite -> alora.before-posters.sqlite\n";
}

$cats = [];
foreach (q('SELECT id, slug FROM categories')->fetchAll() as $c) {
    $cats[$c['slug']] = (int) $c['id'];
}

function set_product_image(int $productId, string $shopStem, string $alt, int $sort = 0): void
{
    $shop = STORAGE . "/enhanced/shop/$shopStem.jpg";
    $cut = STORAGE . "/enhanced/cutout/$shopStem.png";
    if (!is_file($shop)) {
        echo "  ! missing $shop\n";
        return;
    }
    $path = "p/$shopStem";
    [$w, $h] = build_webp($shop, $path);
    if (is_file($cut)) {
        build_webp($cut, "$path-cut");
    }
    if ($sort === 0) {
        q('DELETE FROM product_images WHERE product_id = ?', [$productId]);
    }
    q('INSERT INTO product_images (product_id, original, path, alt, width, height, sort) VALUES (?,?,?,?,?,?,?)',
        [$productId, "$shopStem.jpg", $path, $alt, $w, $h, $sort]);
}

function upsert_product(
    string $slug,
    string $name,
    int $priceCents,
    string $shortDesc,
    string $htmlDesc,
    array $catSlugs,
    ?string $shopStem = null,
    ?string $replaceSlug = null
): int {
    $id = 0;
    if ($replaceSlug) {
        $id = (int) q('SELECT id FROM products WHERE slug = ?', [$replaceSlug])->fetchColumn();
    }
    if (!$id) {
        $id = (int) q('SELECT id FROM products WHERE slug = ?', [$slug])->fetchColumn();
    }
    if ($id) {
        q('UPDATE products SET slug = ?, name = ?, short_desc = ?, description = ?, price_cents = ?, regular_cents = ?, active = 1 WHERE id = ?',
            [$slug, $name, $shortDesc, $htmlDesc, $priceCents, $priceCents, $id]);
    } else {
        q('INSERT INTO products (slug, name, short_desc, description, price_cents, regular_cents, stock_qty, active) VALUES (?,?,?,?,?,?,NULL,1)',
            [$slug, $name, $shortDesc, $htmlDesc, $priceCents, $priceCents]);
        $id = (int) db()->lastInsertId();
    }
    q('DELETE FROM product_categories WHERE product_id = ?', [$id]);
    global $cats;
    foreach ($catSlugs as $cs) {
        if (isset($cats[$cs])) {
            q('INSERT OR IGNORE INTO product_categories (product_id, category_id) VALUES (?, ?)', [$id, $cats[$cs]]);
        }
    }
    if ($shopStem) {
        set_product_image($id, $shopStem, $name, 0);
    } else {
        q('UPDATE product_images SET alt = ? WHERE product_id = ?', [$name, $id]);
    }
    echo "OK [$slug] $name -> R" . number_format($priceCents / 100, 2) . "\n";
    return $id;
}

// 1. Build WebP files for the 4 real painted Teachers Box lids + give Starter Set a real painted-box thumbnail too
foreach (['tb-lid-houbart', 'tb-lid-elma', 'tb-lid-spies', 'tb-lid-inge', 'tb-starter', 'tb-lid-houbart-2', 'tb-lid-burger', 'tb-lid-labuschagne', 'tb-lid-rulyn', 'tb-lid-spies-2'] as $lidStem) {
    $src = STORAGE . "/enhanced/shop/$lidStem.jpg";
    if (is_file($src)) {
        build_webp($src, "p/$lidStem");
    }
}
$starterId = (int) q("SELECT id FROM products WHERE slug = 'teachers-box'")->fetchColumn();
if ($starterId && is_file(STORAGE . '/enhanced/shop/tb-starter.jpg')) {   // open box beside its lid (owner, 30 Nov)
    set_product_image($starterId, 'tb-starter', 'Personalised Teachers Stationery Box — Starter Set');
}

// 2. Add Teachers Box Combo 1 (R250) and Combo 2 (R300) (builder options, no shop category so they behave like teachers-box)
upsert_product(
    'teachers-box-combo-1',
    'Personalised Teachers Box — Combo 1',
    25000,
    'Personalised multi-compartment classroom organiser box filled with clips, pins, highlighter, flags, pens, ruler, stickers and mini stapler.',
    '<p>A personalised multi-compartment classroom organiser box painted with your name, grade or design.</p><ul><li>Personalised compartment organiser box</li><li>Colourful paper clips, push pins &amp; elastic bands</li><li>Neon highlighter &amp; arrow/butterfly page flags</li><li>Fun patterned pens, pencil &amp; 30 cm ruler</li><li>Correction tape &amp; eraser</li><li>Sticky note pad &amp; teacher reward stickers</li><li>Clear tape &amp; mini stapler set</li></ul>',
    [],
    'tb-combo-1'
);
upsert_product(
    'teachers-box-combo-2',
    'Personalised Teachers Box — Combo 2',
    30000,
    'Deluxe personalised multi-compartment classroom organiser box with gel pens, colouring pencils, pastel highlighters, flags, stickers and mini stapler.',
    '<p>Our deluxe personalised multi-compartment classroom organiser box, custom-lettered with your name and design.</p><ul><li>Personalised compartment organiser box</li><li>Coloured gel pens &amp; colouring pencils</li><li>3 pastel mini highlighters &amp; yellow sticky note block</li><li>Black &amp; patterned pens + correction fluid pen</li><li>Butterfly &amp; arrow page flags + star stickers</li><li>Eraser, clear tape &amp; mini stapler set</li></ul>',
    [],
    'tb-combo-2'
);

// 3. Poster 001 -> Study Essential Set (R280)
upsert_product(
    'study-essential-set',
    'Study Essential Set',
    28000,
    'Complete 15-piece student stationery & study set in a strawberry clear zip case.',
    '<p>Everything students need to stay organised, focused and ready to succeed.</p><ul><li>1 Strawberry zip pencil case</li><li>1 Weekly/daily planner &amp; 1 notebook</li><li>1 Pack of neon gel ink pens (8 colours)</li><li>2 Highlighters, 1 mechanical pencil, 1 multicolour beaded pen &amp; 1 calligraphy pen</li><li>1 Ruler (20 cm), 1 eraser, 1 sharpener &amp; 1 correction tape</li><li>1 Sticky notes pad, 1 rainbow page marker set &amp; 1 lip balm</li></ul>',
    ['stationary-lovers', 'ready-packed-gifts'],
    'poster-study-essential-set',
    'new-001'
);

// 4. Poster 002 + raw photo 019 -> Teacher Marking Kit (R350) on new-019
upsert_product(
    'teacher-marking-kit',
    'Teacher Marking Kit',
    35000,
    'Complete teacher marking, planning & classroom stationery kit in a cherry zip pouch.',
    '<p>Everything you need to mark, plan and inspire — packed in a cheerful cherry zip pouch.</p><ul><li>Cherry zip stationery bag</li><li>Pastel gel pens (6-pack), pens, pencils &amp; beaded pen</li><li>2 Deli Accent highlighters (blue &amp; pink)</li><li>Floral daily planner, to-do pad &amp; 20 cm ruler</li><li>Mini stapler set with staples, correction tape &amp; eraser</li><li>2 rolls of washi tape, motivational sticker, bookmark &amp; heart/arrow sticky flags</li></ul>',
    ['stationary-lovers', 'ready-packed-gifts'],
    'poster-teacher-marking-kit',
    'new-019'
);

// 5. Poster 004 + raw photos 092-097 -> 6 Coffee With Jesus Combos (R120 each)
$coffeeCombos = [
    ['new-092', 'coffee-with-jesus-proverbs-9-10',    'Coffee With Jesus Combo — Proverbs 9:10',       null,             '"The fear of the Lord is the beginning of wisdom" blush floral scripture zip pouch, pink pen, "Cultivate Kindness" coaster, cross bookmark and floral keyring.'],
    ['new-093', 'coffee-with-jesus-1-corinthians-13', 'Coffee With Jesus Combo — 1 Corinthians 13:13', 'unsorted-u093-1', '"Faith, Hope, Love — the greatest of these is Love" sky-blue floral scripture zip pouch, cream pen, "Be Still and Know" coaster, cross bookmark and blue floral keyring.'],
    ['new-094', 'coffee-with-jesus-proverbs-31-26',   'Coffee With Jesus Combo — Proverbs 31:26',      null,             '"She opens her mouth with wisdom" white rose scripture zip pouch, neutral pen, "Pray Without Ceasing" coaster, cross bookmark and red floral keyring.'],
    ['new-095', 'coffee-with-jesus-proverbs-31-30',   'Coffee With Jesus Combo — Proverbs 31:30',      null,             '"A woman who fears the Lord is to be praised" royal-blue floral scripture zip pouch, taupe pen, "I Thank My God" coaster, cross bookmark and white floral keyring.'],
    ['new-096', 'coffee-with-jesus-matthew-19-26',    'Coffee With Jesus Combo — Matthew 19:26',       null,             '"With God all things are possible" mint rose scripture zip pouch, teal pen, "I Am the Lord Who Heals You" coaster, cross bookmark and blue floral keyring.'],
    ['new-097', 'coffee-with-jesus-romans-12-12',     'Coffee With Jesus Combo — Romans 12:12',        null,             '"Rejoice in hope, be patient in tribulation, be constant in prayer" navy floral scripture zip pouch, blue pen, "Joy Comes in the Morning" coaster, cross bookmark and gold floral keyring.'],
];
foreach ($coffeeCombos as [$oldSlug, $slug, $name, $rebuiltStem, $desc]) {
    upsert_product(
        $slug,
        $name,
        12000,
        'Scripture zip pouch, matching pen, floral coaster, cross bookmark and floral keyring.',
        '<p>' . htmlspecialchars($desc, ENT_QUOTES, 'UTF-8') . '</p>',
        ['christian-girlies', 'ready-packed-gifts'],
        $rebuiltStem,
        $oldSlug
    );
}

// 6. Poster 005 + raw photo 098 -> 2 Notes to God Combos (R150 each)
upsert_product(
    'notes-to-god-combo-galatians-6-9',
    'Notes to God Combo — Galatians 6:9',
    15000,
    'Mint floral scripture zip pouch with pen, smiley stacking pen, sticky flags, popsicle highlighter, cross bookmark, daisy keyring and tassel bookmark.',
    '<p>"Let us not become weary in doing good… if we do not give up" (Galatians 6:9) mint floral zip pouch paired with a sage pen, rainbow smiley stacking pen, neon sticky flags, mint popsicle highlighter, scripture cross bookmark, green daisy keyring and Psalm 119:105 floral tassel bookmark.</p>',
    ['christian-girlies', 'ready-packed-gifts'],
    'unsorted-u098-1',
    'new-098'
);
upsert_product(
    'notes-to-god-combo-philippians-4-13',
    'Notes to God Combo — Philippians 4:13',
    15000,
    'Sunflower scripture zip pouch with pen, smiley stacking pen, sticky flags, popsicle highlighter, eraser, cross bookmark, daisy keyring and bookmark.',
    '<p>"I can do all things through Christ who strengthens me" (Philippians 4:13) yellow sunflower zip pouch paired with a yellow pen, rainbow smiley stacking pen, neon sticky flags, yellow popsicle highlighter, eraser, scripture cross bookmark, yellow daisy keyring and 2 Samuel 22:2 bookmark.</p>',
    ['christian-girlies', 'ready-packed-gifts'],
    'poster-notes-to-god-philippians',
    'new-005'
);

// 7. Poster 118 -> 4 Christmas DIY Kits
$xmasKits = [
    ['new-118', 'christmas-cookie-decorating-kit', 'Christmas Cookie Decorating Kit', 12000, 'xmas-cookie-decorating-kit',
     '4 plain Christmas-shape sugar cookies, 4 icing bags (red, green, white & gold), Christmas sprinkles and instruction card in a gift box.'],
    [null,      'christmas-paint-your-own-cookie-box', 'Christmas Paint Your Own Cookie Box', 10000, 'xmas-paint-cookie-box',
     'Outlined Christmas sugar cookies, edible paint palette, paintbrushes and instruction card in a gift box.'],
    [null,      'christmas-bauble-painting-kit', 'Christmas Bauble Painting Kit', 18000, 'xmas-bauble-painting-kit',
     '4 plain Christmas baubles, paints (red, green, white & gold), paintbrushes, hanging ribbons and instruction card in a gift box.'],
    [null,      'christmas-miniature-house-kit', 'Christmas Miniature House Kit', 15000, 'xmas-miniature-house-kit',
     'Miniature plaster house figures, paints (red, green, white & gold), paintbrushes and instruction card in a gift box.'],
];
foreach ($xmasKits as [$oldSlug, $slug, $name, $cents, $stem, $desc]) {
    upsert_product(
        $slug,
        $name,
        $cents,
        $desc,
        '<p>' . htmlspecialchars($desc, ENT_QUOTES, 'UTF-8') . '</p>',
        ['creative-corner', 'ready-packed-gifts'],
        $stem,
        $oldSlug
    );
}

// 8. Poster 121 -> 9 Everyday DIY Creative Kits
$diyKits = [
    ['new-121', 'rhinestone-and-paint-glass-kit', 'Rhinestone & Paint Glass Kit', 30000, 'diy-rhinestone-paint-glass-kit',
     'Stemless glass kit with paint pots, paintbrushes, colourful rhinestone organizer tray, glue and applicator in a gift box.'],
    [null,      'painted-glass-set', 'Painted Glass Set', 12000, 'diy-painted-glass-set',
     'Wine glass painting gift set with paint strip, paintbrushes and gift box.'],
    [null,      'rhinestone-glass-tumbler-kit', 'Rhinestone Glass Tumbler Kit', 20000, 'diy-rhinestone-glass-tumbler',
     'Glass can tumbler with bamboo lid, colourful rhinestone tray, glue and applicator in a gift box.'],
    [null,      'paint-your-own-cookie-box', 'Paint Your Own Cookie Box', 10000, 'diy-paint-cookie-box',
     'Outlined sugar cookies, edible paint palette, paintbrushes and instruction card in a gift box.'],
    [null,      'paint-your-plant-kit', 'Paint Your Plant Kit', 12000, 'diy-paint-your-plant-kit',
     'Pot painting kit with plain plant pot, paint pots, paintbrushes and instruction card in a gift box.'],
    [null,      'plaster-flower-painting-kit', 'Plaster Flower Painting Kit', 8000, 'diy-plaster-flower-kit',
     'Gift-wrapped plaster daisy flower with paint pots and paintbrush.'],
    [null,      'miniature-house-painting-kit', 'Miniature House Painting Kit', 15000, 'diy-miniature-house-kit',
     '5 plaster miniature houses with paint pots and paintbrushes in a gift box.'],
    [null,      'cookie-decorating-kit', 'Cookie Decorating Kit', 12000, 'diy-cookie-decorating-kit',
     '4 plain shaped sugar cookies (heart, flower, butterfly & circle), pastel icing bags and sprinkles in a gift box.'],
    [null,      'diy-canvas-painting-kit', 'DIY Canvas Painting Kit', 10000, 'diy-canvas-painting-kit',
     'Mini blank canvas with wooden easel, paint strip and paintbrush.'],
];
foreach ($diyKits as [$oldSlug, $slug, $name, $cents, $stem, $desc]) {
    upsert_product(
        $slug,
        $name,
        $cents,
        $desc,
        '<p>' . htmlspecialchars($desc, ENT_QUOTES, 'UTF-8') . '</p>',
        ['creative-corner', 'ready-packed-gifts'],
        $stem,
        $oldSlug
    );
}

// 9. Deactivate the leftover duplicate poster shells (002 -> moved to 019; 003 & 006 -> moved to /teachers-box/; 004 -> moved to 092-097)
foreach (['new-002', 'new-003', 'new-004', 'new-006'] as $dead) {
    $did = (int) q('SELECT id FROM products WHERE slug = ?', [$dead])->fetchColumn();
    if ($did) {
        q('UPDATE products SET active = 0 WHERE id = ?', [$did]);
        q('DELETE FROM product_categories WHERE product_id = ?', [$did]);
        echo "Deactivated duplicate poster $dead (id=$did)\n";
    }
}

$rem = (int) q("SELECT COUNT(*) FROM products p JOIN product_categories pc ON pc.product_id = p.id JOIN categories c ON c.id = pc.category_id WHERE c.slug = 'unsorted' AND p.active = 1")->fetchColumn();
echo "Done! Remaining items in Unsorted: $rem\n";
