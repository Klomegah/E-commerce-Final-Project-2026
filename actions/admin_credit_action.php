<?php
/*
 * AI Contribution: 55%
 * Independent Contribution: 45%
 *
 * AI-assisted sections:
 * - Saves or deletes one credit: the client name, the work, and the link.
 *
 * Independent thought and direction:
 * - Credits are not the awards page. I asked that directly after the two screens looked the same.
 * - One organisation can have several jobs. I asked for a way to record that without a separate account per job.
 * - The link opens the work, not a vague "connect" target. I removed portfolio, shop, and exhibition as forced link types.
 */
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
