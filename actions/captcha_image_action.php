<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../core/captcha.php';

if (!ask_rate_limit('captcha_image', 60, 300)) {
    header('HTTP/1.1 429 Too Many Requests');
    exit;
}

ask_captcha_render_image();
