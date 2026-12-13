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
$editBack = $back . ($id ? '?edit=' . $id : '');
[$in, $errors] = ask_validate([
    'title' => ['required' => true, 'label' => 'Title', 'max' => 200],
    'body' => ['required' => true, 'label' => 'Awarding body', 'max' => 200],
    'year_label' => ['label' => 'Year', 'max' => 40],
    'url' => ['label' => 'Link', 'type' => 'url', 'max' => 500],
]);
$relatedType = trim($_POST['related_type'] ?? '');
if ($relatedType !== '' && !in_array($relatedType, ['portfolio', 'behind'], true)) {
    $errors['related_type'] = 'Choose portfolio, Behind The Image, or none.';
}
ask_reject($errors, $editBack);
$title = $in['title'];
$body = $in['body'];
[$image, $imageError] = ask_store_image($_FILES['image'] ?? null, 'award');
if ($imageError) {
    ask_form_error($imageError, ['image' => $imageError], $editBack);
}
$savedId = $model->save($id, [
    'title' => $title,
    'body' => $body,
    'year_label' => $in['year_label'],
    'url' => $in['url'],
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
