<?php
/*
 * AI Contribution: 65%
 * Independent Contribution: 35%
 *
 * AI-assisted sections:
 * - Saves or deletes a preset, including the downloadable file and the description.
 *
 * Independent thought and direction:
 * - Presets stay under the shop. I put them back there after a menu change had split them out.
 * - They are a separate paid file from prints. I removed softcopy prints and kept this.
 */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/PresetClass.php';
require_once __DIR__ . '/../classes/SchemaClass.php';

require_admin();

$model = new PresetClass();
$id = (int) ($_POST['preset_id'] ?? 0);
$back = BASE_URL . 'views/admin/presets.php' . ($id ? '?edit=' . $id : '');

if (($_POST['op'] ?? '') === 'delete') {
    $model->delete($id);
    ask_form_success(BASE_URL . 'views/admin/presets.php', 'Preset deleted.');
}

[$in, $errors] = ask_validate([
    'title' => ['required' => true, 'label' => 'Title', 'minlen' => 2, 'max' => 150],
    'summary' => ['label' => 'Short line', 'max' => 255],
    'description' => ['label' => 'Description', 'max' => 5000],
    'works_with' => ['label' => 'Works with', 'max' => 150],
    'price' => ['required' => true, 'label' => 'Price (GH₵)', 'type' => 'number', 'min' => 1, 'maxnum' => 1000000],
    'orientation' => [
        'label' => 'Image orientation',
        'type' => 'enum',
        'options' => ['auto', 'portrait', 'landscape', 'square'],
    ],
]);
ask_reject($errors, $back);
$d = [
    'title' => $in['title'],
    'summary' => $in['summary'],
    'description' => $in['description'],
    'works_with' => $in['works_with'],
    'price' => $in['price'],
    'orientation' => $in['orientation'] ?: 'auto',
    'is_active' => 1,
];
if ($id && !$model->getById($id)) {
    ask_form_error('Preset not found.', [], BASE_URL . 'views/admin/presets.php');
}

(new SchemaClass())->ensureAll();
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
