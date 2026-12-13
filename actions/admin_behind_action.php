<?php
/*
 * AI Contribution: 55%
 * Independent Contribution: 45%
 *
 * AI-assisted sections:
 * - Saves or deletes a Behind the Image story, including the cover, from the admin list and from the writer screen.
 *
 * Independent thought and direction:
 * - Stories on the site are the ones uploaded here. I rejected a tree that invented a fixed set of thirteen stories.
 * - I reported that a story saved in admin showed no images on the live site, and that cover images disappeared until uploads were stored properly.
 */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/BehindClass.php';
require_once __DIR__ . '/../classes/SiteClass.php';

require_admin();

$model = new BehindClass();
$op = $_POST['op'] ?? 'save';
$fromWriter = !empty($_POST['from_writer']);
$back = BASE_URL . 'views/admin/behind.php';

if ($op === 'delete') {
    $model->delete((int) ($_POST['behind_id'] ?? 0));
    ask_form_success($back, 'Story removed.');
}

$id = (int) ($_POST['behind_id'] ?? 0);
$existing = $id > 0 ? $model->getById($id) : null;
$writerBack = BASE_URL . 'views/admin/behind_write.php' . ($id ? '?id=' . $id : '');
$formBack = $fromWriter ? $writerBack : ($back . ($id ? '?edit=' . $id : ''));
[$in, $errors] = ask_validate([
    'title' => ['required' => true, 'label' => 'Title', 'max' => 200],
    'excerpt' => ['label' => 'Subtitle', 'max' => 400],
]);
ask_reject($errors, $formBack);
$title = $in['title'];

$body = (string) ($_POST['body_html'] ?? '');
/* Allow basic rich text from the editor; strip scripts and unsaved blob images. */
$body = preg_replace('#<script\b[^>]*>.*?</script>#is', '', $body);
$body = ask_story_body_html($body);

$links = [];
foreach ((array) ($_POST['links'] ?? []) as $i => $row) {
    if (!is_array($row)) {
        continue;
    }
    $label = trim($row['label'] ?? '');
    $url = trim($row['url'] ?? '');
    if ($label === '' && $url === '' && (int) ($row['ref_id'] ?? 0) < 1) {
        continue;
    }
    $type = $row['link_type'] ?? 'url';
    if (!in_array($type, ['url', 'portfolio', 'behind', 'print', 'preset'], true)) {
        $type = 'url';
    }
    if ($type === 'url' && $url !== '' && ask_http_url($url) === '') {
        ask_form_error('Link ' . ((int) $i + 1) . ' must be a valid web address.', [], $formBack);
    }
    if ($url !== '') {
        $url = ask_http_url($url) ?: $url;
    }
    if (mb_strlen($label) > 200) {
        ask_form_error('Link labels must be 200 characters or fewer.', [], $formBack);
    }
    $links[] = [
        'link_type' => $type,
        'label' => $label,
        'url' => $url,
        'ref_id' => (int) ($row['ref_id'] ?? 0),
    ];
}

$publish = ($_POST['save_mode'] ?? '') === 'publish' || !empty($_POST['is_published']);
$id = $model->save($id, [
    'title' => $title,
    'excerpt' => $in['excerpt'],
    'body_html' => $body,
    'theme' => $_POST['theme'] ?? 'plaster',
    'is_published' => $publish,
]);

if (isset($_POST['portfolio_item_id'])) {
    (new SiteClass())->attachStory($id, (int) $_POST['portfolio_item_id']);
}

if (!empty($_POST['remove_cover'])) {
    $model->setCover($id, null);
}
if (!empty($_FILES['cover']['name'])) {
    [$file, $err] = ask_store_image($_FILES['cover'], 'behind');
    if ($err) {
        ask_form_error($err, [], $fromWriter ? (BASE_URL . 'views/admin/behind_write.php?id=' . $id) : ($back . '?edit=' . $id));
    }
    if ($file) {
        $model->setCover($id, $file);
    }
}
if ($existing) {
    $removed = array_diff(ask_html_images($existing['body_html'] ?? ''), ask_html_images($body));
    foreach ($removed as $name) {
        ask_forget_image($name);
    }
}

$msg = $publish ? 'Story published.' : 'Draft saved.';
ask_form_success($fromWriter ? (BASE_URL . 'views/admin/behind_write.php?id=' . $id) : $back, $msg);
