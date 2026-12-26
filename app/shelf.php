<?php
declare(strict_types=1);
/**
 * Category pages show the same type of product together (25 Dec 2026, owner: "all the masks together").
 * The type comes from the words in the name, so new products from the phone app find their own place.
 * Per category: the types in the order they are shown, then the words, first match wins.
 * 'rest' is the place of everything that no word matches.
 */
const SHELF = [
    'bath-body' => [['sets', 'masks', 'lips', 'makeup', 'lashes', 'hair', 'rest', 'perfume', 'soap', 'salts', 'bombs'], [
        'perfume' => 'perfume|fragrance|body mist',
        'sets' => '\bspa\b|combo|\bkits?\b|hamper',
        'masks' => '\bmasks?\b|patch',
        'lips' => '\blips?\b|lipstick|gloss',
        'lashes' => 'lash',
        'hair' => '\bhair|\bbows?\b|scrunchie|headband',
        'makeup' => 'mascara|brush|blender|mirror|wipes|make-?up|powder|foundation|concealer|blush|eyeliner|eyeshadow|palette',
        'soap' => 'soap',
        'salts' => 'bath salt',
        'bombs' => 'bath bomb|shower',
        'scent' => '\d ?ml\b',
    ]],
    'nails' => [['nails', 'rest', 'glue', 'oil', 'tools', 'cream'], [
        'glue' => 'glue',
        'oil' => '\boil\b',
        'tools' => '\bfiles?\b|clip|cutter|buffer|tool',
        'cream' => 'cream\b(?!y)',
        'nails' => '\bnails\b|press-?\s?ons?',
    ]],
    'stationary-lovers' => [['pens', 'highlighters', 'pencils', 'desk', 'books', 'notes', 'bookmarks', 'rest', 'sets'], [
        'sets' => 'bookmark set|combo|\bkit\b|essential|colouring set',
        'bookmarks' => 'bookmark',
        'highlighters' => 'highlighter|lollipop',
        'pencils' => 'pencil|crayon',
        'pens' => '\bpens?\b|marker',
        'desk' => 'sharpener|eraser|ruler|kni(fe|ves)|scissor|stapler',
        'books' => 'book|planner|journal|diary',
        'notes' => 'sticky|sticker|washi|tape|notes',
    ]],
    'christian-girlies' => [['kits', 'coffee', 'notes', 'pens', 'rest', 'bookmarks'], [
        'kits' => '\bkit\b', 'coffee' => 'coffee', 'notes' => 'combo|notebook|journal', 'pens' => '\bpens?\b', 'bookmarks' => 'bookmark',
    ]],
    'home-glow' => [['flowers', 'rest', 'animals', 'camping', 'patterns', 'teacher', 'nurse', 'christmas', 'combos', 'mugs', 'straws'], [
        'combos' => 'combo|hairclip|scrunchie',
        'christmas' => 'christmas|holly',
        'mugs' => '\bmugs?\b',
        'straws' => 'straw$|straws',
        'nurse' => 'nurse',
        'teacher' => 'teach|to learn',
        'camping' => 'camp|weekend forecast',
        'animals' => 'flamingo|dolphin|elephant|turtle|\bowl\b|horse|butterfl|\bcat\b|\bdog\b',
        'patterns' => 'moroccan|boho',
        'flowers' => 'flower|floral|dais(y|ies)|roses?\b|leaves|fynbos|dragonfly|mushroom|autumn|sunflower',
    ]],
    'ready-packed-gifts' => [['spa', 'beauty', 'perfume', 'tumblers', 'christian', 'rest', 'stationery', 'teacher'], [
        'spa' => '\bspa\b',
        'perfume' => 'perfume',
        'christian' => 'jesus|to god|bible',
        'tumblers' => 'tumbler|scrunchie',
        'teacher' => 'teacher',
        'stationery' => 'bookmark|study|stationery',
        'beauty' => 'combo|beauty',
    ]],
    'accessories' => [['hoops', 'bollywood', 'wooden', 'roses', 'rest', 'hair', 'bracelets', 'necklaces', 'keychains', 'mirrors'], [
        'hair' => '\bhair|clips?\b|\bbows?\b|scrunchie|headband',
        'bracelets' => 'bracelet|bangle',
        'necklaces' => 'necklace|pendant|\brings?\b',
        'keychains' => 'key ?(chain|ring)',
        'mirrors' => 'mirror',
        'hoops' => 'hoop',
        'bollywood' => 'bollywood',
        'wooden' => 'wooden',
        'roses' => '\broses\b',
    ]],
    'creative-corner' => [['glass', 'rest', 'diy', 'cookies'], ['diy' => '^DIY\b', 'cookies' => 'cookie', 'glass' => 'glass']],
];

/** Where a product stands on the page of a category (a smaller number is higher up). */
function shelf_place(string $category, string $name): int
{
    [$order, $words] = SHELF[$category];
    foreach ($words as $type => $re) {
        if (preg_match('/' . $re . '/iu', $name)) {
            return (int) array_search($type === 'scent' ? 'perfume' : $type, $order, true);
        }
    }
    return (int) array_search('rest', $order, true);
}

/** The same type together; inside a type what is in stock first, then by name (Nurse Cup 1, 2, 3). */
function shelf_sort(string $category, array $products): array
{
    if (!isset(SHELF[$category])) return $products;
    $key = [];
    foreach ($products as $p) $key[$p['id']] = [shelf_place($category, $p['name']), in_stock($p) ? 0 : 1];
    usort($products, fn ($a, $b) => $key[$a['id']] <=> $key[$b['id']] ?: strnatcasecmp($a['name'], $b['name']) ?: $b['id'] <=> $a['id']);
    return $products;
}
