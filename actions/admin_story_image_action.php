<?php
require_once __DIR__ . '/../core/core.php';

require_admin();

if (empty($_FILES['image']['name'])) {
    ask_json(['ok' => false, 'message' => 'Choose an image.'], 400);
}

[$file, $err] = ask_store_image($_FILES['image'], 'story');
if ($err || !$file) {
    ask_json(['ok' => false, 'message' => $err ?: 'Could not add the image.'], 400);
}

ask_json(['ok' => true, 'url' => print_image_url($file)]);
