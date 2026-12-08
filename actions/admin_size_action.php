<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/SizeClass.php';

require_admin();

$model = new SizeClass();
$back = BASE_URL . 'views/admin/sizes.php';
$op = $_POST['op'] ?? 'save';

if ($op === 'delete') {
    $id = (int) ($_POST['size_id'] ?? 0);
    if ($id < 1) {
        ask_form_error('That size could not be removed.', [], $back);
    }
    $model->delete($id);
    ask_form_success($back, 'Size removed.');
}

$id = (int) ($_POST['size_id'] ?? 0);
$label = trim($_POST['label'] ?? '');
if ($label === '') {
    ask_form_error('Give the size a label (e.g. A1).', [], $back . ($id ? '?edit=' . $id : ''));
}

$model->save($id, $label, (int) ($_POST['sort_order'] ?? 0), !empty($_POST['is_active']) ? 1 : 0);
ask_form_success($back, 'Size saved.');
