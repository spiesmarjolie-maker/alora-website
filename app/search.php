<?php
declare(strict_types=1);
/**
 * Shop search (22 Dec 2026, owner: "very easy to find things").
 * Looks at the name, the descriptions and the category names; every word typed must be found somewhere.
 * Plurals and a few everyday words are understood ("earrings", "press ons", "jewellery", "lashes").
 * Best matches come first: a word in the name counts most, then the category, then the description.
 */

/** Words shoppers use that the shop words differently. Each typed word may match any word in its list. */
const SEARCH_SAME = [
    'jewellery' => ['jewellery', 'jewelry', 'earring', 'hoop', 'bracelet', 'necklace', 'stud', 'pendant'],
    'jewelry' => ['jewellery', 'jewelry', 'earring', 'hoop', 'bracelet', 'necklace', 'stud', 'pendant'],
    'earing' => ['earring'],
    'lash' => ['lash', 'eyelash'],
    'pressons' => ['press-on', 'press on', 'presson'],
    'presson' => ['press-on', 'press on', 'presson'],
    'nail' => ['nail', 'press-on'],
    'cup' => ['cup', 'tumbler', 'glass', 'mug'],
    'tumbler' => ['tumbler', 'cup', 'glass'],
    'stationary' => ['stationery', 'stationary'],
    'stationery' => ['stationery', 'stationary'],
    'pamper' => ['pamper', 'spa', 'bath', 'beauty'],
    'makeup' => ['makeup', 'make-up', 'lip', 'eyelash', 'gloss', 'brush'],
    'scent' => ['scent', 'perfume', 'fragrance'],
    'perfume' => ['perfume', 'fragrance', 'scent'],
    'christian' => ['christian', 'bible', 'faith', 'scripture', 'jesus', 'verse'],
    'faith' => ['faith', 'bible', 'christian', 'scripture', 'jesus', 'verse'],
    'pdf' => ['pdf', 'printable', 'download', 'digital'],
    'printable' => ['pdf', 'printable', 'download', 'digital'],
    'download' => ['pdf', 'printable', 'download', 'digital'],
    'kid' => ['kid', 'child', 'girl', 'boy'],
    'child' => ['kid', 'child', 'girl', 'boy'],
    'xmas' => ['christmas', 'xmas'],
    'hairclip' => ['hair clip', 'hair-clip', 'claw clip', 'clip'],
];

/** Lower-case, accents and odd marks removed, "press-ons" style words kept together. */
function search_norm(string $s): string
{
    $s = mb_strtolower(html_entity_decode(strip_tags($s), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    $s = strtr($s, ['’' => "'", '‘' => "'", '–' => '-', '—' => '-']);
    return trim(preg_replace('/[^a-z0-9\'\- ]+/u', ' ', $s));
}

/** A typed word in its plain form: "earrings" -> "earring", "brushes" -> "brush", "boxes" -> "box". */
function search_stem(string $w): string
{
    $w = trim($w, "'-");
    if (in_array($w, ['xmas', 'yes', 'lotus', 'cactus', 'canvas', 'bus'], true)) return $w;
    if (mb_strlen($w) > 4 && str_ends_with($w, 'ies')) return mb_substr($w, 0, -3) . 'y';
    if (mb_strlen($w) > 4 && preg_match('/(sh|ch|x|ss)es$/', $w)) return mb_substr($w, 0, -2);
    if (mb_strlen($w) > 3 && str_ends_with($w, 's') && !str_ends_with($w, 'ss')) return mb_substr($w, 0, -1);
    return $w;
}

/** The words of a search, each with everything it may match. Little words ("a", "the", "for") are left out. */
function search_terms(string $q): array
{
    $q = search_norm($q);
    $q = preg_replace('/\bpress[\s-]*ons?\b/', 'presson', $q);          // "press on", "press-ons" -> one word
    $q = preg_replace('/\bhair[\s-]*clips?\b/', 'hairclip', $q);
    $skip = ['a', 'an', 'the', 'and', 'for', 'with', 'of', 'to', 'in', 'my', 'me', 'some', 'set'];
    $terms = [];
    foreach (preg_split('/\s+/', $q, -1, PREG_SPLIT_NO_EMPTY) as $w) {
        $w = search_stem($w);
        if ($w === '' || in_array($w, $skip, true)) continue;
        // The word as typed matches the start of a word ("earr" finds earrings while typing);
        // the other words it stands for must match as whole words ("stud" must not find "Study").
        $forms = [$w => true];
        foreach (SEARCH_SAME[$w] ?? [] as $f) $forms[search_norm($f)] ??= false;
        $terms[] = $forms;
    }
    return $terms;
}

/**
 * True when one of the forms is in the text. A form marked true may be the start of a word ("pen" finds "pens",
 * "pencil", not "open"); the others must be a whole word, plural allowed ("stud" finds "studs", not "Study").
 */
function search_hit(string $text, array $forms): bool
{
    foreach ($forms as $f => $start) {
        $f = (string) $f;
        if ($f === '') continue;
        $end = $start ? '' : '(?:s|es)?(?![a-z0-9])';
        if (preg_match('/(?<![a-z0-9])' . preg_quote($f, '/') . $end . '/u', $text)) return true;
    }
    return false;
}

/**
 * Products for a search, best first. $where/$args narrow it the same way as products() (category, in stock).
 * Returns [] for a search with no usable words.
 */
function search_products(string $q, string $where = '1', array $args = [], bool $withUnpriced = false): array
{
    $terms = search_terms($q);
    if (!$terms) return [];
    $all = products($where, $args, '(p.stock_qty IS NULL OR p.stock_qty > 0) DESC, p.id DESC', 2000, false, $withUnpriced);
    if (!$all) return [];
    $cats = [];
    foreach (q('SELECT pc.product_id, c.name FROM product_categories pc JOIN categories c ON c.id = pc.category_id') as $r) {
        $cats[$r['product_id']] = ($cats[$r['product_id']] ?? '') . ' ' . $r['name'];
    }
    $desc = [];
    foreach (q('SELECT id, short_desc, description FROM products WHERE active = 1') as $r) {
        $desc[$r['id']] = search_norm(($r['short_desc'] ?? '') . ' ' . ($r['description'] ?? ''));
    }
    $found = [];
    foreach ($all as $i => $p) {
        $name = search_norm($p['name']);
        $cat = search_norm($cats[$p['id']] ?? '');
        $text = $desc[$p['id']] ?? '';
        $score = 0;
        foreach ($terms as $forms) {
            if (search_hit($name, $forms)) $score += 6;
            elseif (search_hit($cat, $forms)) $score += 3;
            elseif (search_hit($text, $forms)) $score += 1;
            else continue 2;                                     // every word must be found somewhere
        }
        if (str_contains($name, search_norm($q))) $score += 4;   // the whole phrase in the name: right at the top
        $found[] = [$score, in_stock($p) ? 1 : 0, -$i, $p];
    }
    rsort($found);
    return array_column($found, 3);
}
