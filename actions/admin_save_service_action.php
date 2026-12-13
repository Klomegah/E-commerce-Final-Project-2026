<?php
/*
 * AI Contribution: 55%
 * Independent Contribution: 45%
 *
 * AI-assisted sections:
 * - Creates, updates, or deletes a service, including the longer detail text and the fixed-price flag.
 *
 * Independent thought and direction:
 * - I wrote the service descriptions (what a job includes, that a quote comes before payment) and then found Details still showed nothing.
 * - I limited how much of that text sits on the card. The rest opens under Details. Fixed-price services are the ones that take payment immediately.
 */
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

$d = [
    'name' => trim($_POST['name'] ?? ''),
    'summary' => trim($_POST['summary'] ?? ''),
    'description' => $detail,
    'detail_text' => $detail,
    'price_type' => ($_POST['price_type'] ?? '') === 'fixed' ? 'fixed' : 'enquiry',
    'price' => (float) ($_POST['price'] ?? 0),
    'duration' => trim($_POST['duration'] ?? ''),
    'includes' => '',
    'related_type' => trim($_POST['related_type'] ?? '') ?: null,
    'related_id' => (int) ($_POST['related_id'] ?? 0) ?: null,
    'related_url' => trim($_POST['related_url'] ?? '') ?: null,
    'consult_free_minutes' => max(0, (int) ($_POST['consult_free_minutes'] ?? 0)),
    'is_consultation' => max(0, (int) ($_POST['consult_free_minutes'] ?? 0)) > 0,
    'is_active' => 1,
    'sort_order' => 99,
];

if ($d['name'] === '' || $d['summary'] === '') {
    ask_form_error('A service needs a name and a one-line summary.', [], $back);
}
if ($d['price_type'] === 'fixed' && $d['price'] <= 0) {
    ask_form_error('Fixed-price services need a price.', [], $back);
}
if ($id > 0) {
    $existing = $model->getById($id);
    $d['sort_order'] = (int) ($existing['sort_order'] ?? 0);
}
$model->save($id, $d);
ask_form_success(BASE_URL . 'views/admin/services.php', 'Service saved.');
