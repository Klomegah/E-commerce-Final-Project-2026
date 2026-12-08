<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../classes/MediaClass.php';

$name = basename((string) ($_GET['f'] ?? ''));
if (!preg_match('/^[A-Za-z0-9._-]+\.(jpe?g|png|webp|gif)$/i', $name)) {
    http_response_code(404);
    exit;
}

$mimeFor = [
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png' => 'image/png',
    'webp' => 'image/webp',
    'gif' => 'image/gif',
];
$ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
$disk = __DIR__ . '/../uploads/' . $name;

if (is_file($disk)) {
    $mime = $mimeFor[$ext] ?? 'application/octet-stream';
    header('Content-Type: ' . $mime);
    header('Cache-Control: public, max-age=86400');
    header('Content-Length: ' . filesize($disk));
    readfile($disk);
    exit;
}

$row = (new MediaClass())->get($name);
if (!$row || $row['bytes'] === '' || $row['bytes'] === null) {
    http_response_code(404);
    exit;
}

header('Content-Type: ' . ($row['mime'] ?: ($mimeFor[$ext] ?? 'application/octet-stream')));
header('Cache-Control: public, max-age=86400');
header('Content-Length: ' . strlen($row['bytes']));
echo $row['bytes'];
