<?php
/*
 * AI Contribution: 60%
 * Independent Contribution: 40%
 *
 * AI-assisted sections:
 * - Passes the print form, including the photograph, to the print controller and returns to the form.
 *
 * Independent thought and direction:
 * - Uploading a print puts it on the site. I removed the "show on portfolio" switch after I had to keep repeating that.
 * - I removed softcopy from this save. A print is a physical print.
 * - I reported live uploads that never appeared, and required the stored file to survive a Railway restart.
 */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/PrintController.php';

require_admin();

$id = (int) ($_POST['print_id'] ?? 0);
$back = BASE_URL . 'views/admin/print_form.php' . ($id ? '?id=' . $id : '');

[$printId, $error, $errors] = array_pad((new PrintController())->saveFromForm(
    $id,
    $_POST,
    $_FILES['image'] ?? null
), 3, []);
if (!$printId) {
    ask_form_error($error, is_array($errors) ? $errors : [], $back);
}
ask_form_success(
    BASE_URL . 'views/admin/prints.php',
    $error !== '' ? $error : 'Print saved.'
);
