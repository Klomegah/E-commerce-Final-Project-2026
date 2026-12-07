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
$href = now_film_href(now_expand_link($link));
if ($title === '' || $link === '') {
    ask_form_error('A name and a video link are required.', [], $edit);
}
if ($href === '') {
    ask_form_error('Paste a video link.', [], $edit);
}

$existing = $id > 0 ? $model->getById($id) : null;
$model->save($id, [
    'title' => $title,
    'description' => trim($_POST['description'] ?? ''),
    'youtube_url' => $href,
    'sort_order' => $existing ? (int) $existing['sort_order'] : 0,
    'is_active' => 1,
]);
ask_form_success($back, 'Film saved.');
