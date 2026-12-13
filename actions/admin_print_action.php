<?php
/*
 * AI Contribution: 60%
 * Independent Contribution: 40%
 *
 * AI-assisted sections:
 * - Trash, restore, and permanent delete for a print.
 *
 * Independent thought and direction:
 * - I asked for a delete that actually changes the list, after size delete confirmed and did nothing.
 * - I kept restore, so a print is not destroyed on the first click. I also asked that the control stay the word Delete, not a bin icon.
 */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/PrintClass.php';

require_admin();

$model = new PrintClass();
$op = $_POST['op'] ?? '';
$id = (int) ($_POST['print_id'] ?? 0);
$back = BASE_URL . 'views/admin/prints.php' . (!empty($_POST['trashed']) ? '?trashed=1' : '');

if ($id < 1) {
    ask_form_error('Print not found.', [], $back);
}

if ($op === 'trash') {
    $model->trash($id);
    ask_log_activity('Print removed from the shop', 'Prints', (string) $id);
    ask_form_success($back, 'Deleted from the shop. You can restore it from the bin.');
}

if ($op === 'restore') {
    $model->restore($id);
    ask_log_activity('Print restored', 'Prints', (string) $id);
    ask_form_success(BASE_URL . 'views/admin/prints.php', 'Print restored.');
}

if ($op === 'purge') {
    if (!$model->purge($id)) {
        ask_form_error('Only trashed prints can be permanently deleted.', [], $back);
    }
    ask_log_activity('Print permanently deleted', 'Prints', (string) $id);
    ask_form_success($back, 'Permanently deleted.');
}

ask_form_error('Unknown action.', [], $back);
