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

[$in, $errors] = ask_validate([
    'name' => ['required' => true, 'label' => 'Name', 'max' => 150],
    'summary' => ['required' => true, 'label' => 'One-line summary', 'max' => 255],
    'detail_text' => ['label' => 'Popup details', 'max' => 8000],
    'price_type' => ['required' => true, 'label' => 'Price type', 'type' => 'enum', 'options' => ['fixed', 'enquiry']],
    'price' => ['label' => 'Price (GH₵)', 'type' => 'number', 'min' => 0, 'maxnum' => 1000000],
    'duration' => ['label' => 'Duration', 'max' => 80],
    'consult_free_minutes' => ['label' => 'Free minutes', 'type' => 'int', 'min' => 0, 'maxnum' => 1440],
    'related_url' => ['label' => 'Link', 'type' => 'url', 'max' => 500],
]);
if (empty($errors['price']) && ($in['price_type'] ?? '') === 'fixed' && (float) ($in['price'] ?? 0) < 1) {
    $errors['price'] = 'Fixed-price services need a price of at least 1.';
}
ask_reject($errors, $back);
$detail = $in['detail_text'];
$minutes = (int) $in['consult_free_minutes'];

$d = [
    'name' => $in['name'],
    'summary' => $in['summary'],
    'description' => $detail,
    'detail_text' => $detail,
    'price_type' => $in['price_type'],
    'price' => (float) $in['price'],
    'duration' => $in['duration'],
    'includes' => '',
    'related_type' => trim($_POST['related_type'] ?? '') ?: null,
    'related_id' => (int) ($_POST['related_id'] ?? 0) ?: null,
    'related_url' => $in['related_url'] ?: null,
    'consult_free_minutes' => $minutes,
    'is_consultation' => $minutes > 0,
    'is_active' => 1,
    'sort_order' => 99,
];
if ($id > 0) {
    $existing = $model->getById($id);
    $d['sort_order'] = (int) ($existing['sort_order'] ?? 0);
}
$model->save($id, $d);
ask_form_success(BASE_URL . 'views/admin/services.php', 'Service saved.');
