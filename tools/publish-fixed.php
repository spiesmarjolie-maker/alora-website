<?php
// Put corrected photos in the shop under a new name (old ones are cached in browsers for 30 days).
//   php -c dev/php.ini tools/publish-fixed.php <folder> [only,these,names]
// {name}.png|jpg -> p/{name}-v2, {name}-cut.png -> p/{name}-v2-cut; also adds them to app/migrations/3-photos.php
require __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/images.php';
$only = isset($argv[2]) ? explode(',', $argv[2]) : null;
$listFile = __DIR__ . '/../app/migrations/3-photos.php';
$list = require $listFile;
foreach (glob($argv[1] . '/*.{png,jpg}', GLOB_BRACE) as $f) {
    $n = pathinfo($f, PATHINFO_FILENAME);
    $isCut = str_ends_with($n, '-cut');
    $base = $isCut ? substr($n, 0, -4) : $n;
    if ($n[0] === '_' || ($only && !in_array($base, $only, true)) || !is_file(PUBLIC_DIR . "/media/p/$base-600.webp")) continue;
    foreach (IMAGE_WIDTHS as $w) @unlink(PUBLIC_DIR . "/media/p/$base-v2" . ($isCut ? '-cut' : '') . "-$w.webp");
    build_webp($f, "p/$base-v2" . ($isCut ? '-cut' : ''));
    if (!$isCut) $list["p/$base"] = "p/$base-v2";
    echo "$n\n";
}
ksort($list);
file_put_contents($listFile, "<?php\n// Photos corrected after the owner's walk-through: old path => new path.\nreturn " . var_export($list, true) . ";\n");
