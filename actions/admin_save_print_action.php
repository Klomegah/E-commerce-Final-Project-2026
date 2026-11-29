<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/PrintController.php';

require_admin();

$id = (int) ($_POST['print_id'] ?? 0);
$back = BASE_URL . 'views/admin/print_form.php' . ($id ? '?id=' . $id : '');

[$printId, $error] = (new PrintController())->saveFromForm(
    $id,
    $_POST,
    $_FILES['image'] ?? null,
    $_FILES['softcopy_file'] ?? null
);
if (!$printId) {
    ask_form_error($error, [], $back);
}
ask_form_success(
    BASE_URL . 'views/admin/prints.php',
    $error !== '' ? $error : 'Print saved.'
);
