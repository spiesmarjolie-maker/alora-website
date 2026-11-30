<?php
// Owner's names, prices and categories for the Unsorted pieces (iPad walkthrough, 30 Nov 2026).
// Applies: name, slug, price, description, categories (Unsorted removed), colour options, hide/merge.
//   php -c dev/php.ini tools/unsorted-names.php            (safe to run again)
declare(strict_types=1);
require __DIR__ . '/../app/db.php';

const HG = ['home-glow'];
const ST = ['stationary-lovers'];
const STG = ['stationary-lovers', 'ready-packed-gifts'];   // stationery in a package / set
const BE = ['bath-body'];
const BEG = ['bath-body', 'ready-packed-gifts'];          // beauty combos
const AC = ['accessories'];
const NA = ['nails'];
const CG = ['christian-girlies'];
const COMBO = ['ready-packed-gifts', 'stationary-lovers', 'bath-body'];

$tumbler = fn (string $d) => "Glass can tumbler with a bamboo lid and glass straw, wrapped in our $d design.";
$combo = 'Includes a bookmark, 4-colour pen, mechanical pencil, eraser, highlighter, page flags, a claw clip, '
    . 'a lip balm, a Strawberry Lip Mask, a Black Pearl & Caviar eye mask and a sleeping mask.';

// u => [name, rand, categories, description, options (colours) or null]
$P = [
    7  => ['Dragonfly Tumbler', 100, HG, $tumbler('dragonfly and wildflower')],
    8  => ['Wildflowers Tumbler', 100, HG, $tumbler('wildflowers')],
    9  => ['Wildflowers Tumbler 2', 100, HG, $tumbler('wildflowers')],
    10 => ['Dandelion Flowers Tumbler', 100, HG, $tumbler('dandelion flowers')],
    11 => ['Sunflower Dots Tumbler', 100, HG, $tumbler('sunflowers and dots')],
    12 => ['Daisies Tumbler', 100, HG, $tumbler('daisies')],
    13 => ['Green Leaves Tumbler', 100, HG, $tumbler('green leaves')],
    14 => ['Daisies with Dots Tumbler', 100, HG, $tumbler('daisies and dots')],
    15 => ['Mini Colouring Set', 50, STG, 'A mini colouring set for little artists.'],
    16 => ['Daily Planner Set', 40, STG, 'Daily planner pad with a matching notepad.'],
    17 => ['Stickers', 20, ST, 'A pack of 10 sticker sheets.'],
    18 => ['Goodnight Notebook', 10, ST, 'A little spiral notebook with a night-sky cover.'],
    25 => ['Roses Tumbler', 100, HG, $tumbler('roses')],
    26 => ['Purple Daisy, Pink Daisy Tumbler', 100, HG, 'Purple glass can tumbler with a bamboo lid and glass straw, wrapped in our purple and pink daisy design.'],
    27 => ['Purple Floral Tumbler', 100, HG, $tumbler('purple floral')],
    28 => ['Mini Wildflowers Tumbler', 100, HG, $tumbler('mini wildflowers')],
    29 => ['Green Leaves Tumbler 2', 100, HG, $tumbler('green leaves')],
    30 => ['Green Leaves Tumbler 3', 100, HG, $tumbler('green leaves')],
    31 => ['Green Leaves Tumbler 4', 100, HG, $tumbler('green leaves')],
    32 => ['Green Leaves Tumbler 5', 100, HG, $tumbler('green leaves')],
    33 => ['Green Leaves Tumbler 6', 100, HG, $tumbler('green leaves')],
    34 => ['Nurse Cup 1', 100, HG, $tumbler('nurse')],
    35 => ['Nurse Cup 2', 100, HG, $tumbler('nurse')],
    36 => ['Nurse Cup 3', 100, HG, $tumbler('nurse')],
    37 => ['Nurse Cup 4', 100, HG, $tumbler('nurse')],
    38 => ['Cute Bows', 20, AC, 'Pretty fabric hair bow. R20 each.'],
    39 => ['Strawberry Lip Mask', 15, BE, 'Strawberry lip mask for soft, smooth lips.'],
    40 => ['Nose Patch', 10, BE, 'Blackhead nose patch.'],
    41 => ['Black Pearl Eye Mask', 10, BE, 'Black Pearl & Caviar under-eye mask.'],
    42 => ['Mini Mascara', 15, BE, 'A mini mascara, perfect for your handbag.'],
    43 => ['Lip Gloss', 10, BE, 'Lip gloss.'],
    44 => ['Hair Claw Clips', 10, AC, 'Hair claw clip. R10 each.'],
    45 => ['Mini Flower Hair Clips', 15, AC, 'Mini flower hair clips.'],
    46 => ['Floral Pearl Hair Clips', 15, AC, 'Floral hair clips with pearl details.'],
    47 => ['Cute Perfumes', 20, BE, 'A cute little perfume.'],
    49 => ['Makeup Brush Set', 20, BE, 'Mini makeup brush set.'],
    50 => ['Strawberry Lip Gloss', 15, BE, 'Strawberry lip gloss.'],
    51 => ['Compact Mirror', 20, ['bath-body', 'accessories'], 'Pretty mandala compact mirror. Designs vary.'],
    52 => ['Coconut Face Mask', 15, BE, 'Kiss Beauty coconut serum sheet mask: hydrating, brightening and glowing.'],
    53 => ['Hand Mask', 20, BE, 'Hydrating hand mask.'],
    54 => ['Foot Mask', 20, BE, 'Hydrating foot mask.'],
    55 => ['Perfume & Hand Cream Combo', 30, BEG, 'A perfume and hand cream set. Scents and designs vary, so the one you receive may differ from the photo.'],
    56 => ['Perfume Stick', 20, BE, 'A handy perfume stick.'],
    57 => ['Highlighters', 10, ST, 'Highlighter, R10 each. Colours available: green, orange, pink, purple, yellow and blue.', ['Green', 'Orange', 'Pink', 'Purple', 'Yellow', 'Blue']],
    58 => ['Portable Mini Wipes', 10, BE, 'A pocket pack of mini wipes.'],
    59 => ['Sticky Notes', 15, ST, 'Sticky notes with page flags.'],
    60 => ['Rainbow Hair Clips', 15, AC, 'Rainbow flower hair clips.'],
    61 => ['Mini Blenders', 10, BE, 'Mini makeup blender sponges.'],
    62 => ['Lasting Colour Lip Gloss', 10, BE, 'Long-lasting colour lip gloss.'],
    63 => ['Lip Oils', 10, BE, 'Fruity lip oil.'],
    64 => ['Pens', 10, ST, 'Smooth click pen. R10 a pen, choose your colour.', ['Navy', 'Sky blue', 'Raspberry', 'Pink', 'Orange', 'Yellow', 'Green', 'Dark green']],
    66 => ['24K Gold Lip Gloss', 10, BE, '24K gold lip gloss.'],
    67 => ['Nail Oil', 10, NA, 'Nourishing nail oil.'],
    68 => ['Cuticle Oil', 15, NA, 'Cuticle oil.'],
    69 => ['Zip Pouches', 50, AC, 'Clear zip pouch with a cute print. Designs vary.'],
    70 => ['Vitamin E Lip Oil', 15, BE, 'Vitamin E lip oil.'],
    71 => ['Sleeping Mask', 10, BE, 'Overnight sleeping mask.'],
    72 => ['Pink Spa Set', 50, BEG, 'Spa headband, fluffy wristbands, a scalp massager and a flower clip.'],
    73 => ['Blue Spa Set', 50, BEG, 'Spa headband, fluffy wristbands, a scalp massager and a flower clip.'],
    74 => ['Yellow Spa Set', 50, BEG, 'Spa headband, fluffy wristbands, a scalp massager and a flower clip.'],
    75 => ['Purple Spa Set', 50, BEG, 'Spa headband, fluffy wristbands, a scalp massager and a flower clip.'],
    76 => ['Nail Clip Sets', 30, NA, 'Manicure set in a soft case. Choose your colour.', ['Dusty pink', 'Turquoise', 'Purple', 'Dark blue']],
    77 => ['Multi-Colour Pen', 15, ST, 'Multi-colour click pen. R15 a pen, choose your colour.', ['Pink', 'Purple', 'Green', 'Blue']],
    78 => ['Mechanical Pencils', 10, ST, 'Metallic mechanical pencil. Choose your colour.', ['Silver', 'Blue', 'Purple', 'Gold']],
    79 => ['Ruler', 10, ST, '15 cm ruler.'],
    80 => ['Pencil', 8, ST, 'Metallic pencil. R8 a pencil.'],
    81 => ['Sharpeners', 10, ST, 'Pencil sharpener with a container. Choose your colour.', ['Yellow', 'Blue', 'Pink', 'Green']],
    82 => ['Creative Knives', 10, ST, 'Mini craft knife. Choose your colour.', ['Green', 'Blue', 'Pink', 'Orange']],
    83 => ['Mini Books', 15, ST, 'Mini notebook. Choose your colour.', ['Cream', 'Purple', 'Blue', 'Pink']],
    84 => ['Neon Gel Ink Pens', 20, ST, 'A pack of neon gel ink pens.'],
    85 => ['Lollipops', 8, ['ready-packed-gifts'], 'Sold separately, R8 each. Choose your colour.', ['Blue', 'Green', 'Orange', 'Pink', 'Yellow', 'Purple']],
    86 => ['Weekly Planner', 20, ST, 'Weekly planner pad.'],
    87 => ['Calligraphy Pens', 15, ST, 'Calligraphy pen. R15 a pen, choose your colour.', ['Red', 'Gold', 'Green', 'Blue', 'Purple', 'Black']],
    88 => ['Mini Bible Journaling Kit', 40, CG, 'A mini Bible journaling kit.'],
    89 => ['Basic Spa Kit', 80, BEG, 'A basic spa kit with face, hand and foot masks and a spa headband.'],
    90 => ['Cutesy Spa Kit', 120, BEG, 'A cutesy spa kit full of pamper goodies.'],
    91 => ['Bible Journaling Kit', 40, CG, 'Bible journaling kit with stickers, page flags and journaling cards.'],
    99 => ['Mini Perfume Pouch', 30, BEG, 'A clear zip pouch with mini perfumes and beauty treats. Contents may vary from the photo.'],
    100 => ['Bible Journaling Kit – In the Presence of God', 200, CG, 'Shine Like the Star journal, the 366-day devotional "In the Presence of God" (Izak de Villiers), highlighter, page flags, pens and an eraser.'],
    101 => ['Bible Journaling Kit – In die Teenwoordigheid van God', 200, CG, 'Shine Like the Star journal, the Afrikaans 366-day devotional "In die Teenwoordigheid van God" (Izak de Villiers), highlighter, page flags, pens and an eraser.'],
    102 => ['Bible Journaling Kit 1', 250, CG, 'The devotional "Hope for Each Morning" (Joanna Teigen), a scripture pouch, notebook, page flags, pen, pencil, keyring and a mirror.'],
    103 => ['Bible Journaling Kit 2', 250, CG, 'The Afrikaans devotional "Hoop vir elke More" (Joanna Teigen), a scripture pouch, notebook, page flags, pen, keyring and a mirror.'],
    104 => ['Rhinestone Press-Ons', 80, NA, 'Press-on nails with rhinestones.'],
    105 => ['Daisy Press-Ons', 50, NA, 'Daisy press-on nails.'],
    106 => ['Marble Pink Nails', 80, NA, 'Pink marble press-on nails.'],
    107 => ['Black Marble Nails', 80, NA, 'Black marble press-on nails.'],
    108 => ['Rainbow Nails', 50, NA, 'Rainbow press-on nails.'],
    109 => ['Ombre Silver Nails', 50, NA, 'Silver ombre press-on nails.'],
    110 => ['Blue Hearts Nails', 50, NA, 'Press-on nails with blue hearts.'],
    111 => ['Pink Glitter Nails', 50, NA, 'Pink glitter press-on nails.'],
    112 => ['Pink Hearts Nails', 50, NA, 'Pink press-on nails with hearts and glitter tips.'],
    113 => ['Chrome Pink Nails', 50, NA, 'Chrome pink press-on nails.'],
    114 => ['Pink Floral Bookmark Set', 120, COMBO, $combo],
    115 => ['Bookmark Set', 120, COMBO, $combo],
    117 => ['Cream Floral Bookmark Set', 120, COMBO, $combo],
    120 => ['Crayon Bookmark Set', 120, COMBO, $combo],
    122 => ['Purple Bookmark Set', 120, COMBO, $combo],
    123 => ['Apple Bookmark Set', 120, COMBO, $combo],
    119 => ['Teacher Appreciation Combo', 180, COMBO, 'Teacher Appreciation Day gift combo: a ruler, staples and a stapler, highlighter, pens, eraser, sharpener, sticky notes, a hair clip, a lip mask and under-eye patches.'],
];
const HIDE = [65, 115];     // 065: no longer in stock; 115: same combo as 114/117/120/122/123 but its photo has no bookmark
const MERGE = [48 => 51];   // u048's photo goes onto u051 (one mirror product)

db()->exec('PRAGMA foreign_keys = ON');
if (!in_array('options', q('PRAGMA table_info(products)')->fetchAll(PDO::FETCH_COLUMN, 1), true)) {
    db()->exec('ALTER TABLE products ADD COLUMN options TEXT');   // JSON list of colour choices
}
$cat = array_column(q('SELECT slug, id FROM categories')->fetchAll(), 'id', 'slug');
$id = fn (int $u) => (int) q('SELECT id FROM products WHERE wp_id IS NULL AND slug = ? OR sku = ?', ['new-' . sprintf('%03d', $u), 'U' . sprintf('%03d', $u)])->fetchColumn();
$slugify = fn (string $s) => trim(preg_replace('/[^a-z0-9]+/', '-', strtolower(iconv('UTF-8', 'ASCII//TRANSLIT', $s))), '-');

$pdo = db();
$pdo->beginTransaction();
foreach ($P as $u => $row) {
    [$name, $rand, $cats, $desc] = $row;
    $opts = $row[4] ?? null;
    $pid = (int) q('SELECT id FROM products WHERE sku = ? OR slug = ? OR slug IN (SELECT slug FROM products WHERE name = ?)',
        ['U' . sprintf('%03d', $u), 'new-' . sprintf('%03d', $u), 'Unsorted ' . sprintf('%03d', $u)])->fetchColumn();
    if (!$pid) { echo "missing u$u\n"; continue; }
    $slug = $slugify($name);
    if (q('SELECT 1 FROM products WHERE slug = ? AND id != ?', [$slug, $pid])->fetchColumn()) $slug .= '-' . sprintf('%03d', $u);
    q("UPDATE products SET name = ?, slug = ?, sku = ?, price_cents = ?, regular_cents = ?, short_desc = ?, options = ?, active = 1,
       updated_at = datetime('now') WHERE id = ?",
        [$name, $slug, 'U' . sprintf('%03d', $u), $rand * 100, $rand * 100, '<p>' . htmlspecialchars($desc) . '</p>', $opts ? json_encode($opts) : null, $pid]);
    // the "still being named and priced" placeholder from tools/add-unsorted.php no longer applies
    q("UPDATE products SET description = '' WHERE id = ? AND description LIKE '%still being named and priced%'", [$pid]);
    q('DELETE FROM product_categories WHERE product_id = ?', [$pid]);
    foreach ($cats as $c) q('INSERT INTO product_categories (product_id, category_id) VALUES (?, ?)', [$pid, $cat[$c]]);
    q('UPDATE product_images SET alt = ? WHERE product_id = ?', [$name, $pid]);
    // old address keeps working
    q('INSERT OR IGNORE INTO redirects (old_path, new_path) VALUES (?, ?)', ['/product/new-' . sprintf('%03d', $u) . '/', "/product/$slug/"]);
}
foreach (HIDE as $u) q("UPDATE products SET active = 0 WHERE slug = ? OR sku = ?", ['new-' . sprintf('%03d', $u), 'U' . sprintf('%03d', $u)]);
foreach (MERGE as $from => $to) {
    $f = (int) q('SELECT id FROM products WHERE slug = ? OR sku = ?', ['new-' . sprintf('%03d', $from), 'U' . sprintf('%03d', $from)])->fetchColumn();
    $t = (int) q('SELECT id FROM products WHERE sku = ?', ['U' . sprintf('%03d', $to)])->fetchColumn();
    if ($f && $t && !q('SELECT 1 FROM product_images WHERE product_id = ? AND path = ?', [$t, 'p/unsorted-u048-1'])->fetchColumn()) {
        q('INSERT INTO product_images (product_id, original, path, alt, width, height, sort) SELECT ?, original, path, ?, width, height, 1 FROM product_images WHERE product_id = ? ORDER BY sort LIMIT 1',
            [$t, 'Compact mirror, open', $f]);
    }
    if ($f) q('UPDATE products SET active = 0 WHERE id = ?', [$f]);
}
$pdo->commit();
echo count($P), " products updated\n";
