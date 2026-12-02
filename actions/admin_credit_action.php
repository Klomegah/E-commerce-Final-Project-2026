<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/CreditClass.php';

require_admin();

$model = new CreditClass();
$op = $_POST['op'] ?? 'save';
$back = BASE_URL . 'views/admin/credits.php';

if ($op === 'delete') {
    $model->delete((int) ($_POST['credit_id'] ?? 0));
    ask_form_success($back, 'Credit removed.');
}

$id = (int) ($_POST['credit_id'] ?? 0);
$name = trim($_POST['name'] ?? '');
if ($name === '') {
    ask_form_error('Name is required.', ['name' => 'Required'], $back . ($id ? '?edit=' . $id : ''));
}

$existing = $id > 0 ? $model->getById($id) : null;
$id = $model->save($id, [
    'name' => $name,
    'url' => trim($_POST['url'] ?? ''),
    'kind' => $_POST['kind'] ?? 'client',
    'show_marquee' => 1,
    'is_active' => 1,
    'sort_order' => $existing ? (int) $existing['sort_order'] : 0,
]);

if (!empty($_FILES['image']['name'])) {
    [$file, $err] = ask_store_image($_FILES['image'], 'credit');
    if ($err) {
        ask_form_error($err, [], $back . '?edit=' . $id);
    }
    if ($file) {
        $model->setImage($id, $file);
    }
}

ask_form_success($back, 'Credit saved.');
