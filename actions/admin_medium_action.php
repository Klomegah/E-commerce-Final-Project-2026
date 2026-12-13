<?php
/*
 * AI Contribution: 50%
 * Independent Contribution: 50%
 *
 * AI-assisted sections:
 * - Save and delete a print medium (paper or frame type). Same save-or-delete shape as the CrownCare category actions.
 *
 * Independent thought and direction:
 * - A print price is size plus medium. I set that when one price per print stopped matching how the studio sells.
 * - Delete has to remove the medium, which is the same failure I hit on sizes.
 */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/MediumClass.php';

require_admin();

$model = new MediumClass();
$back = BASE_URL . 'views/admin/mediums.php';
$op = $_POST['op'] ?? 'save';

if ($op === 'delete') {
    $model->delete((int) ($_POST['medium_id'] ?? 0));
    ask_form_success($back, 'Medium removed.');
}

$id = (int) ($_POST['medium_id'] ?? 0);
$editBack = $back . ($id ? '?edit=' . $id : '');
[$in, $errors] = ask_validate([
    'label' => ['required' => true, 'label' => 'Name', 'max' => 120],
    'sort_order' => ['label' => 'Order', 'type' => 'int', 'min' => 0, 'maxnum' => 9999],
]);
ask_reject($errors, $editBack);
$label = $in['label'];
if ($id > 0) {
    $existing = $model->getById($id);
    if (!$existing) {
        ask_form_error('That medium is gone.', [], $back);
    }
    $key = $existing['medium_key'];
} else {
    $key = $model->keyFromLabel($label);
}

$model->save($id, $key, $label, (int) $in['sort_order'], 1);
ask_form_success($back, 'Medium saved.');
