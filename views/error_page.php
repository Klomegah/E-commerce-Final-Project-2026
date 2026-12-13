<?php
/*
 * AI Contribution: 40%
 * Independent Contribution: 60%
 *
 * AI-assisted sections:
 * - Repurposed the CrownCare error page for a missing print, order, or booking.
 *
 * Independent thought and direction:
 * - A missing page uses the CrownCare error screen, with this studio's name and a way back to the shop.
 * - On the live site the error is this page. The PHP details stay in the log. I set that once the site was on Railway.
 */
$errorCode = (int) ($errorCode ?? 404);
$titles = [404 => 'Page not found', 403 => 'Not allowed', 500 => 'Something went wrong'];
$title = $titles[$errorCode] ?? 'Something went wrong';
$base = defined('BASE_URL') ? BASE_URL : '/';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($title) ?> - AskPhotos</title>
    <link rel="stylesheet" href="<?= htmlspecialchars($base) ?>css/tokens.css">
    <link rel="stylesheet" href="<?= htmlspecialchars($base) ?>css/base.css">
    <link rel="stylesheet" href="<?= htmlspecialchars($base) ?>css/components.css">
</head>
<body class="error-body">
    <div class="error-box">
        <p class="label"><?= $errorCode ?></p>
        <h1><?= htmlspecialchars($title) ?></h1>
        <p><?= $errorCode === 404 ? "The page you're looking for isn't here." : 'Please try again in a moment.' ?></p>
        <a class="btn btn-primary" href="<?= htmlspecialchars($base) ?>index.php">Back to home</a>
    </div>
</body>
</html>
