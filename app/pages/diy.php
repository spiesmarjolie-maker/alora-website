<?php
// DIY paint-your-own (owner's WhatsApp, 29 Nov 2026): plaster pieces with paints.
//   Flower kit R50 (choose the flower), Succulent combo R50, Teddy combo R30: paints and brush included.
//   Letters R5 a letter, tall houses R15 a house, little houses R5 a house: plus R5 per paint colour chosen.
// Each kit is its own little form; choices go into the order note at checkout (see checkout.php).
// Piece pictures: public/media/diy/{photo}-{n}.webp, made by tools/diy-cut.py.
const DIY_FLOWERS = ['daisy' => ['Daisy', '01-flower-r50-2'], 'star' => ['Star flower', '02-flower-options-1'],
    'rose' => ['Rose', '02-flower-options-2'], 'lily' => ['Water lily', '02-flower-options-3']];
const DIY_PAINTS = BOX_COLOURS;   // the Teachers Box colours (app/shop.php)
const DIY_TALL = ['tall-1' => ['Tall house 1', '06-big-houses-r15-1'], 'tall-2' => ['Tall house 2', '06-big-houses-r15-2'],
    'tall-3' => ['Tall house 3', '06-big-houses-r15-3']];
// Little houses, grouped as in the owner's photos.
const DIY_LITTLE = [
    'Little 3D houses' => ['house-1' => '07-small-houses-a-1', 'house-2' => '07-small-houses-a-2', 'house-3' => '07-small-houses-a-3',
        'house-4' => '07-small-houses-a-4', 'house-5' => '07-small-houses-a-5', 'house-6' => '07-small-houses-a-6',
        'house-7' => '07-small-houses-a-7', 'house-8' => '07-small-houses-a-8', 'house-9' => '07-small-houses-a-9'],
    'Churches' => ['church-1' => '08-small-churches-1', 'church-2' => '08-small-churches-2', 'church-3' => '08-small-churches-3',
        'church-4' => '08-small-churches-4'],
    'Flat houses with a heart' => ['heart-1' => '09-small-houses-b-2', 'heart-2' => '09-small-houses-b-4', 'heart-3' => '09-small-houses-b-5',
        'heart-4' => '09-small-houses-b-6', 'heart-5' => '09-small-houses-b-7'],
    'Flat mini houses' => ['mini-1' => '10-small-houses-c-1', 'mini-2' => '10-small-houses-c-5', 'mini-3' => '10-small-houses-c-6',
        'mini-4' => '10-small-houses-c-7', 'mini-5' => '10-small-houses-c-8', 'mini-6' => '10-small-houses-c-9',
        'mini-7' => '10-small-houses-c-10', 'mini-8' => '10-small-houses-c-11', 'mini-9' => '10-small-houses-c-12',
        'mini-10' => '10-small-houses-c-13', 'mini-11' => '10-small-houses-c-14'],
];
const DIY_LITTLE_ONE = ['Little 3D houses' => 'Little 3D house', 'Churches' => 'Church',
    'Flat houses with a heart' => 'Flat heart house', 'Flat mini houses' => 'Flat mini house'];
const DIY_SLUGS = ['diy-flower-kit', 'diy-succulent-kit', 'diy-teddy-kit', 'diy-letter', 'diy-tall-house', 'diy-little-house', 'diy-paint-colour'];

/** Display name of a little-house key, e.g. "Churches 2". */
function diy_little_name(string $key): string
{
    foreach (DIY_LITTLE as $group => $items) {
        $n = array_search($key, array_keys($items), true);
        if ($n !== false) {
            return DIY_LITTLE_ONE[$group] . ' ' . ($n + 1);
        }
    }
    return $key;
}

$p = [];
foreach (q("SELECT " . PRODUCT_COLS . " FROM products p WHERE p.active = 1 AND p.slug IN ('" . implode("','", DIY_SLUGS) . "')") as $r) {
    $p[$r['slug']] = $r;
}
count($p) === count(DIY_SLUGS) || not_found();

if ($method === 'POST') {
    csrf_check();
    $kit = (string) ($_POST['kit'] ?? '');
    $qty = fn ($v) => max(0, min(20, (int) $v));
    $paints = array_values(array_intersect_key(DIY_PAINTS, array_flip((array) ($_POST['paints'] ?? []))));
    $add = [];      // slug => qty
    $note = '';
    switch ($kit) {
        case 'flower':
            $f = DIY_FLOWERS[$_POST['flower'] ?? ''] ?? null;
            $n = max(1, $qty($_POST['qty'] ?? 1));
            if (!$f) {
                flash('Please choose which flower you would like.');
                redirect('/diy/#flower');
            }
            $add['diy-flower-kit'] = $n;
            $note = "DIY flower kit x$n: {$f[0]}";
            break;
        case 'succulent':
        case 'teddy':
            $n = max(1, $qty($_POST['qty'] ?? 1));
            $add["diy-$kit-kit"] = $n;
            break;
        case 'letters':
            $word = strtoupper(preg_replace('/[^A-Za-z ]/', '', (string) ($_POST['word'] ?? '')));
            $word = trim(preg_replace('/\s+/', ' ', mb_substr($word, 0, 40)));
            $n = strlen(str_replace(' ', '', $word));
            if (!$n) {
                flash('Please type the letters you would like (for example your name).');
                redirect('/diy/#letters');
            }
            $add['diy-letter'] = $n;
            $note = "DIY letters: \"$word\" ($n letters)";
            break;
        case 'tall':
        case 'little':
            $opts = $kit === 'tall' ? array_map(fn ($o) => $o[0], DIY_TALL) : array_map('diy_little_name', array_combine(
                $k = array_merge(...array_map('array_keys', array_values(DIY_LITTLE))), $k));
            $picked = [];
            foreach ((array) ($_POST['house'] ?? []) as $key => $v) {
                if (isset($opts[$key]) && $qty($v) > 0) {
                    $picked[$opts[$key]] = $qty($v);
                }
            }
            if (!$picked) {
                flash('Please choose at least one house.');
                redirect("/diy/#$kit");
            }
            $add[$kit === 'tall' ? 'diy-tall-house' : 'diy-little-house'] = array_sum($picked);
            $note = 'DIY ' . ($kit === 'tall' ? 'tall' : 'little') . ' houses: '
                . implode(', ', array_map(fn ($name, $n) => "$name x$n", array_keys($picked), $picked));
            break;
        default:
            redirect('/diy/');
    }
    // Paint colours (R5 each) for letters and houses; the kits already come with paints.
    if (in_array($kit, ['letters', 'tall', 'little'], true) && $paints) {
        $add['diy-paint-colour'] = count($paints);
        $note .= '; paints: ' . implode(', ', $paints);
    }
    $bag = bag();
    foreach ($add as $slug => $n) {
        $id = (int) $p[$slug]['id'];
        $bag[$id] = ($bag[$id] ?? 0) + $n;
    }
    $_SESSION['bag'] = $bag;
    if ($note !== '') {
        $_SESSION['diy'][] = $note . '.';
    }
    flash('Added to your bag: DIY ' . ['flower' => 'flower kit', 'succulent' => 'succulent combo', 'teddy' => 'teddy combo',
        'letters' => 'letters', 'tall' => 'tall houses', 'little' => 'little houses'][$kit] . '.');
    redirect('/bag/');
}

view('diy', [
    'title' => 'DIY Paint Your Own',
    'description' => 'Alora DIY: plaster flowers, succulents, teddies, letters and houses to paint yourself, from R5.',
    'p' => $p,
]);
