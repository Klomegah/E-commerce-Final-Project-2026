<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/OrderClass.php';

$orders = new OrderClass();
$item = $orders->getSoftcopyItem((int) ($_GET['id'] ?? 0), (string) ($_GET['token'] ?? ''));
$allowed = ['paid', 'in_production', 'packed', 'shipped', 'delivered', 'on_hold'];
$path = ($item && in_array($item['order_status'], $allowed, true) && !empty($item['softcopy_file_resolved']))
    ? ask_softcopy_path($item['softcopy_file_resolved'])
    : '';
if (!$path || !is_file($path)) {
    ask_not_found();
}

$orders->bumpSoftcopyDownload($item['item_id']);
session_write_close();

$downloadName = preg_replace('/[^A-Za-z0-9 ._-]/', '', (string) ($item['softcopy_original'] ?? ''))
    ?: ('ASK-' . $item['print_code'] . '-' . basename($path));

header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . str_replace('"', '', $downloadName) . '"');
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
readfile($path);
