<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/ServiceClass.php';

require_admin();

$model = new ServiceClass();
$id = (int) ($_POST['service_id'] ?? 0);
$back = BASE_URL . 'views/admin/services.php' . ($id ? '?edit=' . $id : '');

if (($_POST['op'] ?? '') === 'delete') {
    $model->delete($id);
    ask_form_success(BASE_URL . 'views/admin/services.php', 'Service deleted.');
}

$detail = trim($_POST['detail_text'] ?? '');
$words = preg_split('/\s+/u', $detail, -1, PREG_SPLIT_NO_EMPTY);
if (count($words) > 100) {
    ask_form_error('Details must be about 100 words or fewer.', [], $back);
}

$d = [
    'name' => trim($_POST['name'] ?? ''),
    'summary' => trim($_POST['summary'] ?? ''),
    'description' => trim($_POST['description'] ?? ''),
    'detail_text' => $detail,
    'price_type' => ($_POST['price_type'] ?? '') === 'fixed' ? 'fixed' : 'enquiry',
    'price' => (float) ($_POST['price'] ?? 0),
    'duration' => trim($_POST['duration'] ?? ''),
    'includes' => trim($_POST['includes'] ?? ''),
    'related_type' => trim($_POST['related_type'] ?? '') ?: null,
    'related_id' => (int) ($_POST['related_id'] ?? 0) ?: null,
    'related_url' => trim($_POST['related_url'] ?? '') ?: null,
    'is_consultation' => !empty($_POST['is_consultation']),
    'consult_free_minutes' => max(0, (int) ($_POST['consult_free_minutes'] ?? 20)),
    'is_active' => 1,
    'sort_order' => (int) ($_POST['sort_order'] ?? ($id > 0 ? 0 : 99)),
];

if ($d['name'] === '' || $d['summary'] === '') {
    ask_form_error('A service needs a name and a one-line summary.', [], $back);
}
if ($d['price_type'] === 'fixed' && $d['price'] <= 0) {
    ask_form_error('Fixed-price services need a price.', [], $back);
}
$model->save($id, $d);
ask_form_success(BASE_URL . 'views/admin/services.php', 'Service saved.');
