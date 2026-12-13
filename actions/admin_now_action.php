<?php
/*
 * AI Contribution: 50%
 * Independent Contribution: 50%
 *
 * AI-assisted sections:
 * - Save, delete, sort, and move a film. Accepts a general video URL, not only a youtube.com watch link.
 *
 * Independent thought and direction:
 * - I named this Narrating Our Waka (NOW) and put it in the menu in capitals.
 * - I rejected a YouTube-only check after a live stream link was refused, then asked for TikTok and other film links as well.
 * - Order is by number, up or down. I did not want drag-and-drop. I also removed the helper text that said the page was only for YouTube.
 */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/NowClass.php';
require_once __DIR__ . '/../classes/SiteClass.php';

require_admin();

$model = new NowClass();
$site = new SiteClass();
$back = BASE_URL . 'views/admin/now.php';
$op = $_POST['op'] ?? 'save';

if ($op === 'save_intro') {
    [$in, $errors] = ask_validate([
        'now_body' => ['label' => 'Description', 'max' => 4000],
    ]);
    ask_reject($errors, $back);
    $site->setSetting('now_body', $in['now_body']);
    ask_form_success($back, 'Description saved.');
}

if ($op === 'sort') {
    $mode = $_POST['now_sort'] ?? 'newest';
    if (!in_array($mode, ['newest', 'oldest', 'custom'], true)) {
        $mode = 'newest';
    }
    if ($mode === 'custom' && $model->sortMode() !== 'custom') {
        $model->freezeCurrentOrder();
    }
    $site->setSetting('now_sort', $mode);
    ask_form_success($back, 'Film order updated.');
}

if ($op === 'move') {
    $model->move((int) ($_POST['film_id'] ?? 0), (int) ($_POST['dir'] ?? 1));
    $site->setSetting('now_sort', 'custom');
    ask_form_success($back, 'Film order updated.');
}

if ($op === 'delete') {
    $model->delete((int) ($_POST['film_id'] ?? 0));
    ask_form_success($back, 'Film removed.');
}

$id = (int) ($_POST['film_id'] ?? 0);
$edit = $back . ($id ? '?edit=' . $id : '');
[$in, $errors] = ask_validate([
    'title' => ['required' => true, 'label' => 'Name', 'max' => 160],
    'description' => ['label' => 'Short description', 'max' => 2000],
    'youtube_url' => ['required' => true, 'label' => 'Video link', 'max' => 500],
]);
$link = $in['youtube_url'] ?? '';
$href = $link === '' ? '' : now_film_href(now_expand_link($link));
if ($link !== '' && $href === '') {
    $errors['youtube_url'] = 'Paste a video link (YouTube, TikTok, or any film URL).';
}
ask_reject($errors, $edit);
$title = $in['title'];

$existing = $id > 0 ? $model->getById($id) : null;
$model->save($id, [
    'title' => $title,
    'description' => $in['description'],
    'youtube_url' => $href,
    'sort_order' => $existing ? (int) $existing['sort_order'] : 0,
    'is_active' => 1,
    'on_homepage' => !empty($_POST['on_homepage']),
]);
ask_form_success($back, 'Film saved.');
