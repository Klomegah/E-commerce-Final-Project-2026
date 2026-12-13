<?php
/*
 * AI Contribution: 55%
 * Independent Contribution: 45%
 *
 * AI-assisted sections:
 * - Accepts one image from the story editor and returns its public URL as JSON.
 *
 * Independent thought and direction:
 * - I wanted pictures inside a story, not only a cover, after drafts were saving text and dropping the images.
 * - The file still has to be on the live site after a reload. I checked stories I had uploaded that same day. When I came back, they were gone.
 */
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
