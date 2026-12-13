<?php
/*
 * AI Contribution: 50%
 * Independent Contribution: 50%
 *
 * AI-assisted sections:
 * - Save and delete a print size. Repurposed from the CrownCare category add and delete actions.
 *
 * Independent thought and direction:
 * - The CrownCare category list was repurposed and kept, and renamed as print sizes.
 * - I found delete asked for confirmation and then left the size in the list. This action is the one that had to remove the row.
 */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/SizeClass.php';

require_admin();

$model = new SizeClass();
$back = BASE_URL . 'views/admin/sizes.php';
$op = $_POST['op'] ?? 'save';

if ($op === 'delete') {
    $id = (int) ($_POST['size_id'] ?? 0);
    if ($id < 1) {
        ask_form_error('That size could not be removed.', [], $back);
    }
    $model->delete($id);
    ask_form_success($back, 'Size removed.');
}

$id = (int) ($_POST['size_id'] ?? 0);
$label = trim($_POST['label'] ?? '');
if ($label === '') {
    ask_form_error('Give the size a label (e.g. A1).', [], $back . ($id ? '?edit=' . $id : ''));
}

$model->save($id, $label, (int) ($_POST['sort_order'] ?? 0), 1);
ask_form_success($back, 'Size saved.');
