<?php
/** The "Meet the owner" part of the About page: photos and a few words, changed here by the shop itself. */
const ABOUT_MAX = 4;
$photos = json_decode((string) setting('about_photos', '[]'), true) ?: [];

if ($method === 'POST') {
    if (($drop = (string) ($_POST['remove'] ?? '')) !== '') {
        if (in_array($drop, $photos, true)) {
            $photos = array_values(array_diff($photos, [$drop]));
            set_setting('about_photos', json_encode($photos));
            delete_webp($drop);
            flash('Photo removed.');
        }
        redirect('/admin/about/');
    }
    $errors = [];
    foreach (uploaded_list('photos') as $f) {
        if (count($photos) >= ABOUT_MAX) {
            $errors[] = 'the page has room for ' . ABOUT_MAX . ' photos; remove one first';
            break;
        }
        $r = save_upload($f, 'about/owner');
        is_string($r) ? $errors[] = $f['name'] . ': ' . $r : $photos[] = $r[0];
    }
    set_setting('about_photos', json_encode($photos));
    set_setting('about_me', mb_substr(trim((string) ($_POST['about_me'] ?? '')), 0, 3000));
    flash('Saved.' . ($errors ? ' Not added: ' . implode('; ', $errors) : ' Your About page is updated.'));
    redirect('/admin/about/');
}

admin_view('about', ['title' => 'About page', 'photos' => $photos, 'text' => setting('about_me', '')]);
