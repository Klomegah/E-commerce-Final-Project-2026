<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/NowClass.php';
require_once __DIR__ . '/../classes/SiteClass.php';

require_admin();

$model = new NowClass();
$site = new SiteClass();
$back = BASE_URL . 'views/admin/now.php';
$op = $_POST['op'] ?? 'save';

if ($op === 'save_intro') {
    $site->setSetting('now_body', trim($_POST['now_body'] ?? ''));
    ask_form_success($back, 'Description saved.');
}

if ($op === 'delete') {
    $model->delete((int) ($_POST['film_id'] ?? 0));
    ask_form_success($back, 'Film removed.');
}

$id = (int) ($_POST['film_id'] ?? 0);
$edit = $back . ($id ? '?edit=' . $id : '');
$title = trim($_POST['title'] ?? '');
$link = trim($_POST['link_url'] ?? ($_POST['youtube_url'] ?? ''));
$href = now_film_href($link);
if ($title === '' || $link === '') {
    ask_form_error('A name and a YouTube link are required.', [], $edit);
}
if ($href === '') {
    ask_form_error('Paste a YouTube link. Watch, share, Shorts, and youtu.be links all work.', [], $edit);
}

$model->save($id, [
    'title' => $title,
    'description' => trim($_POST['description'] ?? ''),
    'youtube_url' => $href,
    'sort_order' => (int) ($_POST['sort_order'] ?? 0),
    'is_active' => isset($_POST['is_active']) ? 1 : 0,
]);
ask_form_success($back, 'Film saved.');
