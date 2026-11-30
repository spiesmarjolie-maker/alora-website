<?php
// Teachers Box: personalised plastic stationery box sets — Starter Set (R150), Combo 1 (R250) or Combo 2 (R300) —
// with the customer's name, grade/subject and design (or their own picture), optional add-ons, and extra stationery.
// The uploaded picture is kept outside public/ (storage/uploads/teachers-box) and only staff can open it.
const TB_COLOURS = BOX_COLOURS;   // app/shop.php: shared with the DIY paint colours
const TB_THEMES = ['florals' => 'Florals', 'sea' => 'Under the sea', 'rainbow' => 'Sunshine & rainbow',
    'science' => 'Science & nature', 'own' => 'My own picture'];
const TB_COMBOS = [
    'teachers-box' => [
        'label' => 'Starter Set',
        'tag' => 'Classic stationery box',
        'items' => ['Personalised stationery box', '8 neon gel ink pens', 'Highlighter', '2 pens', 'Pencil',
            'Pencil sharpener (with container)', 'Page flags / sticky tabs', 'Paper clips'],
    ],
    'teachers-box-combo-1' => [
        'label' => 'Combo 1',
        'tag' => 'Multi-compartment organiser',
        'items' => ['Personalised compartment organiser box', 'Colourful paper clips, push pins & elastic bands',
            'Neon highlighter & arrow/butterfly page flags', 'Fun patterned pens, pencil & 30 cm ruler',
            'Correction tape & eraser', 'Sticky note pad & teacher reward stickers', 'Clear tape & mini stapler set'],
    ],
    'teachers-box-combo-2' => [
        'label' => 'Combo 2',
        'tag' => 'Deluxe compartment organiser',
        'items' => ['Personalised compartment organiser box', 'Coloured gel pens & colouring pencils',
            '3 pastel mini highlighters & sticky note block', 'Black & patterned pens + correction fluid pen',
            'Butterfly & arrow page flags + star stickers', 'Eraser, clear tape & mini stapler set'],
    ],
];
const TB_ADDONS = ['teachers-box-sticker-pack', 'teachers-box-sticky-notes', 'teachers-box-eraser', 'teachers-box-stapler'];
const TB_UPLOAD_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/heic' => 'heic', 'image/heif' => 'heic'];

$comboRows = q("SELECT " . PRODUCT_COLS . " FROM products p WHERE p.active = 1 AND p.slug IN ('" . implode("','", array_keys(TB_COMBOS)) . "')
                ORDER BY p.price_cents")->fetchAll();
$combos = [];
foreach ($comboRows as $r) {
    $meta = TB_COMBOS[$r['slug']] ?? ['label' => $r['name'], 'tag' => '', 'items' => []];
    $combos[$r['slug']] = $r + $meta;
}
$box = $combos['teachers-box'] ?? reset($combos) ?: not_found();
$addons = q("SELECT " . PRODUCT_COLS . " FROM products p WHERE p.active = 1 AND p.slug IN ('" . implode("','", TB_ADDONS) . "')
             ORDER BY p.price_cents")->fetchAll();
// Extra stationery: anything in stock in Stationery Lovers.
$extras = products("(p.stock_qty IS NULL OR p.stock_qty > 0) AND p.id IN (SELECT pc.product_id FROM product_categories pc
                    JOIN categories c ON c.id = pc.category_id WHERE c.slug = 'stationary-lovers')", [], 'p.name');

if ($method === 'POST') {
    csrf_check();
    $v = fn ($k, $max) => mb_substr(trim(preg_replace('/\s+/', ' ', (string) ($_POST[$k] ?? ''))), 0, $max);
    $comboSlug = isset($combos[$_POST['combo'] ?? '']) ? (string) $_POST['combo'] : array_key_first($combos);
    $chosenBox = $combos[$comboSlug];
    $name = $v('box_name', 30);
    $line = $v('box_line', 50);
    $colour = array_key_exists($_POST['colour'] ?? '', TB_COLOURS) ? $_POST['colour'] : 'blue';
    $theme = array_key_exists($_POST['theme'] ?? '', TB_THEMES) ? $_POST['theme'] : 'florals';
    $wish = $v('wish', 300);
    // Back to the form with a message, keeping what they typed.
    $back = function (string $msg) use ($comboSlug, $name, $line, $colour, $theme, $wish): never {
        flash($msg);
        $_SESSION['tb_form'] = ['combo' => $comboSlug] + compact('name', 'line', 'colour', 'theme', 'wish');
        redirect('/teachers-box/');
    };

    if (mb_strlen($name) < 2) {
        $back('Please type the name for the box (for example "Ms Spies").');
    }

    // The customer's own picture (optional; needed for the "My own picture" design).
    $upload = null;
    $f = $_FILES['picture'] ?? null;
    if ($f && $f['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > 10 * 1024 * 1024) {
            $back('That picture could not be uploaded. Please use a photo under 10 MB.');
        }
        $type = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        $ext = TB_UPLOAD_TYPES[$type] ?? null;
        if (!$ext || ($ext !== 'heic' && !@getimagesize($f['tmp_name']))) {
            $back('Please upload a photo (JPG, PNG, WEBP or iPhone HEIC).');
        }
        $dir = STORAGE . '/uploads/teachers-box';
        is_dir($dir) || mkdir($dir, 0750, true);
        $upload = date('Ymd') . '-' . bin2hex(random_bytes(8)) . '.' . $ext;
        if (!move_uploaded_file($f['tmp_name'], "$dir/$upload")) {
            $back('That picture could not be saved. Please try again.');
        }
    }
    if ($theme === 'own' && !$upload) {
        $back('Please choose the picture you want on the box, or pick one of our designs.');
    }

    // Add-ons and extra stationery: only ids that are really on offer here.
    $offered = array_column($addons, null, 'id') + array_column($extras, null, 'id');
    $ids = array_unique(array_map('intval', array_merge((array) ($_POST['addons'] ?? []), (array) ($_POST['extras'] ?? []))));
    $picked = array_values(array_intersect_key($offered, array_flip($ids)));

    $bag = bag();
    $bag[(int) $chosenBox['id']] = ($bag[(int) $chosenBox['id']] ?? 0) + 1;
    foreach ($picked as $p) {
        $bag[(int) $p['id']] = ($bag[(int) $p['id']] ?? 0) + 1;
    }
    $_SESSION['bag'] = $bag;

    // What staff need to make it: goes into the order note at checkout.
    $_SESSION['teachers_boxes'][] = 'TEACHERS BOX (' . $chosenBox['label'] . '): name "' . $name . '"'
        . ($line !== '' ? ', line 2 "' . $line . '"' : '')
        . ', box colour ' . TB_COLOURS[$colour] . ', design ' . TB_THEMES[$theme]
        . ($upload ? ', picture /admin/uploads/' . $upload : '')
        . ($picked ? '. Pack inside: ' . implode(', ', array_column($picked, 'name')) : '')
        . ($wish !== '' ? '. Wishes: ' . $wish : '') . '.';
    unset($_SESSION['tb_form']);
    flash('Your Teachers Box (' . $chosenBox['label'] . ') for "' . $name . '" is in your bag.');
    redirect('/bag/');
}

$form = $_SESSION['tb_form'] ?? [];
unset($_SESSION['tb_form']);
foreach ($extras as &$p) {
    $p['cut'] = $p['image'] && is_file(PUBLIC_DIR . "/media/{$p['image']}-cut-600.webp") ? "/media/{$p['image']}-cut-600.webp" : null;
}
unset($p);

$lids = [
    ['path' => 'p/tb-lid-houbart-2',   'caption' => 'Mrs. Houbart · Gr 1 Teacher, pink roses'],
    ['path' => 'p/tb-lid-burger',      'caption' => 'Mrs. Burger · Physics & Life Science'],
    ['path' => 'p/tb-lid-labuschagne', 'caption' => 'Mrs. Labuschagne · Natuurwetenskappe'],
    ['path' => 'p/tb-lid-rulyn',       'caption' => 'Juffrou Rulyn · ocean blues'],
    ['path' => 'p/tb-lid-spies-2',     'caption' => 'Ms. Spies · Grade 1 Teacher'],
    ['path' => 'p/tb-lid-houbart','caption' => 'Mrs. Houbart · botanical & dinosaurs'],
    ['path' => 'p/tb-lid-elma',    'caption' => 'Juffrou Elma · blue roses'],
    ['path' => 'p/tb-lid-spies',   'caption' => 'Juffrou Spies · blue florals'],
    ['path' => 'p/tb-lid-inge',    'caption' => 'Juffrou Inge · bright sunflower'],
];
$lids = array_values(array_filter($lids, fn ($l) => is_file(PUBLIC_DIR . "/media/{$l['path']}-600.webp")));

view('teachers-box', [
    'title' => 'Teachers Box',
    'description' => 'Personalised Alora Teachers Box: choose the Starter Set (R150), Combo 1 (R250) or Combo 2 (R300), personalised with your name, grade and design.',
    'box' => $box,
    'combos' => $combos,
    'lids' => $lids,
    'addons' => $addons,
    'extras' => $extras,
    'form' => $form,
]);
