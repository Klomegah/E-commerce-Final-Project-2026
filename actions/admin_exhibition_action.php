<?php
/*
 * AI Contribution: 65%
 * Independent Contribution: 35%
 *
 * AI-assisted sections:
 * - Saves or deletes an exhibition record.
 *
 * Independent thought and direction:
 * - Exhibitions are a page the client asked for, separate from the portfolio book.
 * - I directed the layout of that page. This action is the save and delete behind the form.
 */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/ExhibitionClass.php';

require_admin();

$model = new ExhibitionClass();
$op = $_POST['op'] ?? 'save';
$back = BASE_URL . 'views/admin/exhibitions.php';

if ($op === 'delete') {
    $model->delete((int) ($_POST['exhibition_id'] ?? 0));
    ask_form_success($back, 'Exhibition removed.');
}

$id = (int) ($_POST['exhibition_id'] ?? 0);
$title = trim($_POST['title'] ?? '');
if ($title === '') {
    ask_form_error('Title is required.', ['title' => 'Required'], $back . ($id ? '?edit=' . $id : ''));
}

$id = $model->save($id, [
    'title' => $title,
    'venue' => trim($_POST['venue'] ?? ''),
    'location' => trim($_POST['location'] ?? ''),
    'year_label' => trim($_POST['year_label'] ?? ''),
    'url' => trim($_POST['url'] ?? ''),
    'note' => trim($_POST['note'] ?? ''),
    'is_active' => 1,
]);

if (!empty($_POST['remove_image'])) {
    $model->setImage($id, null);
}

if (!empty($_FILES['image']['name'])) {
    [$file, $err] = ask_store_image($_FILES['image'], 'exhibit');
    if ($err) {
        ask_form_error($err, [], $back . '?edit=' . $id);
    }
    if ($file) {
        $model->setImage($id, $file);
    }
}

ask_form_success($back, 'Exhibition saved.');
