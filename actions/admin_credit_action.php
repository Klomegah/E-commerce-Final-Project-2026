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

$id = $model->save($id, [
    'name' => $name,
    'url' => trim($_POST['url'] ?? ''),
    'kind' => $_POST['kind'] ?? 'client',
    'show_marquee' => !empty($_POST['show_marquee']) ? 1 : 0,
    'is_active' => !empty($_POST['is_active']) ? 1 : 0,
    'sort_order' => (int) ($_POST['sort_order'] ?? 0),
]);

if (!empty($_POST['remove_image'])) {
    $model->setImage($id, null);
}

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
