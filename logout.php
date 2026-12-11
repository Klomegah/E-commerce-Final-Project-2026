<?php
require_once __DIR__ . '/core/core.php';

if (is_admin()) {
    ask_log_activity('Signed out', 'Account', '');
}
ask_clear_admin_remember();
$_SESSION = [];
session_regenerate_id(true);
/* No toast — header state is enough. */
redirect(BASE_URL . 'index.php');
