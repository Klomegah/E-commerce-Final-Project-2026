<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/PresetController.php';

$presets = new PresetController();
$sale = $presets->getPaidSale((int) ($_GET['id'] ?? 0), (string) ($_GET['token'] ?? ''));
$path = $sale && $sale['file_name'] ? ASK_DOWNLOAD_DIR . '/' . basename($sale['file_name']) : '';
if (!$path || !is_file($path)) {
    ask_not_found();
}

$presets->countDownload($sale['sale_id']);
session_write_close();

header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . str_replace('"', '', $sale['file_original'] ?: basename($path)) . '"');
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
readfile($path);
