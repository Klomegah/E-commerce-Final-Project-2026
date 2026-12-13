<?php
/*
 * AI Contribution: 65%
 * Independent Contribution: 35%
 *
 * AI-assisted sections:
 * - Saves or deletes an award (title and text).
 *
 * Independent thought and direction:
 * - Awards stay their own page, separate from credits. I checked that after the two were easy to confuse.
 * - The entries are the studio's real awards, which I add in admin. The save and delete code was generated.
 */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/AwardClass.php';

require_admin();

$model = new AwardClass();
$back = BASE_URL . 'views/admin/awards.php';
$op = $_POST['op'] ?? 'save';

if ($op === 'delete') {
    $model->delete((int) ($_POST['award_id'] ?? 0));
    ask_form_success($back, 'Award removed.');
}

$id = (int) ($_POST['award_id'] ?? 0);
$title = trim($_POST['title'] ?? '');
$body = trim($_POST['body'] ?? '');
if ($title === '' || $body === '') {
    ask_form_error('Title and awarding body are required.', [], $back . ($id ? '?edit=' . $id : ''));
}

$relatedType = trim($_POST['related_type'] ?? '');
if (!in_array($relatedType, ['portfolio', 'behind'], true)) {
    $relatedType = '';
}
[$image, $imageError] = ask_store_image($_FILES['image'] ?? null, 'award');
if ($imageError) {
    ask_form_error($imageError, [], $back . ($id ? '?edit=' . $id : ''));
}
$savedId = $model->save($id, [
    'title' => $title,
    'body' => $body,
    'year_label' => trim($_POST['year_label'] ?? ''),
    'url' => trim($_POST['url'] ?? ''),
    'related_type' => $relatedType ?: null,
    'related_id' => (int) ($_POST['related_id'] ?? 0),
    'is_active' => 1,
]);
if ($image) {
    $model->setImage($savedId, $image);
} elseif (!empty($_POST['remove_image'])) {
    $model->setImage($savedId, null);
}
ask_form_success($back, 'Award saved.');
