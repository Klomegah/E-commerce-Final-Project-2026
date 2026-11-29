<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/MediumClass.php';

require_admin();

$model = new MediumClass();
$back = BASE_URL . 'views/admin/mediums.php';
$op = $_POST['op'] ?? 'save';

if ($op === 'delete') {
    $model->delete((int) ($_POST['medium_id'] ?? 0));
    ask_form_success($back, 'Medium removed.');
}

$id = (int) ($_POST['medium_id'] ?? 0);
$key = trim($_POST['medium_key'] ?? '');
$label = trim($_POST['label'] ?? '');
if ($key === '' || $label === '') {
    ask_form_error('Key and label are required.', [], $back . ($id ? '?edit=' . $id : ''));
}

$model->save($id, $key, $label, (int) ($_POST['sort_order'] ?? 0), !empty($_POST['is_active']) ? 1 : 0);
ask_form_success($back, 'Medium saved.');
