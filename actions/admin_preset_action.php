<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/PresetClass.php';

require_admin();

$model = new PresetClass();
$id = (int) ($_POST['preset_id'] ?? 0);
$back = BASE_URL . 'views/admin/presets.php' . ($id ? '?edit=' . $id : '');

if (($_POST['op'] ?? '') === 'delete') {
    $model->delete($id);
    ask_form_success(BASE_URL . 'views/admin/presets.php', 'Preset deleted.');
}

$d = [
    'title' => trim($_POST['title'] ?? ''),
    'summary' => trim($_POST['summary'] ?? ''),
    'description' => trim($_POST['description'] ?? ''),
    'works_with' => trim($_POST['works_with'] ?? ''),
    'price' => round((float) ($_POST['price'] ?? 0), 2),
    'is_active' => 1,
];
if (mb_strlen($d['title']) < 2) {
    ask_form_error('Please enter a title.', [], $back);
}
if ($d['price'] < 1) {
    ask_form_error('Please enter a price of at least GH₵1.', [], $back);
}
if ($id && !$model->getById($id)) {
    ask_form_error('Preset not found.', [], BASE_URL . 'views/admin/presets.php');
}

[$cover, $err1] = ask_store_image($_FILES['image'] ?? null, 'preset');
[$after, $err2] = ask_store_image($_FILES['after_image'] ?? null, 'preset');
[$file, $original, $err3] = ask_store_download($_FILES['preset_file'] ?? null);
if ($err1 || $err2 || $err3) {
    ask_form_error($err1 ?: ($err2 ?: $err3), [], $back);
}

$id = $model->save($id, $d);
if ($cover) {
    $model->setFile($id, 'image', $cover);
}
if ($after) {
    $model->setFile($id, 'after_image', $after);
}
if ($file) {
    $model->setFile($id, 'file_name', $file, $original);
}

$preset = $model->getById($id);
ask_form_success(
    BASE_URL . 'views/admin/presets.php?edit=' . $id,
    $preset['file_name'] ? 'Preset saved.' : 'Saved. Upload the preset file before people can buy it.'
);
