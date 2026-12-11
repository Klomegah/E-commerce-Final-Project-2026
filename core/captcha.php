<?php

/**
 * Homemade image captcha (PHP GD). No third-party API.
 * Mixed case, mild tilt, readable spacing — distorted but still legible.
 */

function ask_captcha_alphabet()
{
    /* Skip 0/O/o and 1/I/l — too easy to confuse when mixed-case. */
    return 'ABCDEFGHJKMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789';
}

function ask_captcha_issue($length = 5)
{
    $chars = ask_captcha_alphabet();
    $max = strlen($chars) - 1;
    $code = '';
    for ($i = 0; $i < $length; $i++) {
        $code .= $chars[random_int(0, $max)];
    }
    $_SESSION['ask_captcha'] = [
        'hash' => hash('sha256', $code),
        'expires' => time() + 600,
    ];
    return $code;
}

function ask_captcha_verify($input)
{
    $stored = $_SESSION['ask_captcha'] ?? null;
    unset($_SESSION['ask_captcha']);
    if (!is_array($stored) || empty($stored['hash']) || empty($stored['expires'])) {
        return false;
    }
    if ((int) $stored['expires'] < time()) {
        return false;
    }
    $guess = preg_replace('/\s+/', '', (string) $input);
    if ($guess === '' || strlen($guess) > 12) {
        return false;
    }
    return hash_equals((string) $stored['hash'], hash('sha256', $guess));
}

/** Draw one character on a transparent tile, mildly rotated. */
function ask_captcha_glyph($char, $angle)
{
    $tile = imagecreatetruecolor(32, 32);
    imagesavealpha($tile, true);
    $transparent = imagecolorallocatealpha($tile, 0, 0, 0, 127);
    imagefill($tile, 0, 0, $transparent);
    $fg = imagecolorallocate($tile, 244, 241, 235);
    imagestring($tile, 5, 9, 7, $char, $fg);
    if ($angle === 0) {
        return $tile;
    }
    $rotated = imagerotate($tile, $angle, $transparent);
    imagedestroy($tile);
    if ($rotated) {
        imagesavealpha($rotated, true);
        return $rotated;
    }
    $tile = imagecreatetruecolor(32, 32);
    imagesavealpha($tile, true);
    $transparent = imagecolorallocatealpha($tile, 0, 0, 0, 127);
    imagefill($tile, 0, 0, $transparent);
    $fg = imagecolorallocate($tile, 244, 241, 235);
    imagestring($tile, 5, 9, 7, $char, $fg);
    return $tile;
}

/** Outputs a PNG captcha image and exits. */
function ask_captcha_render_image()
{
    if (!function_exists('imagecreatetruecolor')) {
        header('HTTP/1.1 500 Internal Server Error');
        exit('GD unavailable');
    }

    $code = ask_captcha_issue(5);
    $width = 230;
    $height = 72;
    $img = imagecreatetruecolor($width, $height);
    if (!$img) {
        header('HTTP/1.1 500 Internal Server Error');
        exit('Could not create captcha');
    }
    imagesavealpha($img, true);

    $bg = imagecolorallocate($img, 37, 37, 37);
    $noise = imagecolorallocate($img, 88, 88, 88);
    $line = imagecolorallocatealpha($img, 160, 145, 110, 70);
    imagefilledrectangle($img, 0, 0, $width, $height, $bg);

    for ($i = 0; $i < 50; $i++) {
        imagesetpixel($img, random_int(0, $width - 1), random_int(0, $height - 1), $noise);
    }
    for ($i = 0; $i < 3; $i++) {
        imageline(
            $img,
            random_int(0, $width),
            random_int(0, $height),
            random_int(0, $width),
            random_int(0, $height),
            $line
        );
    }

    $len = strlen($code);
    $margin = 18;
    $usable = $width - ($margin * 2);
    $step = (int) floor($usable / $len);
    for ($i = 0; $i < $len; $i++) {
        /* Mild tilt only — still distorted, but each letter stays readable. */
        $angle = random_int(-14, 14);
        $glyph = ask_captcha_glyph($code[$i], $angle);
        $gw = imagesx($glyph);
        $gh = imagesy($glyph);
        $x = (int) ($margin + $i * $step + ($step - $gw) / 2 + random_int(-2, 2));
        $y = (int) (($height - $gh) / 2 + random_int(-4, 4));
        imagecopy($img, $glyph, $x, $y, 0, 0, $gw, $gh);
        imagedestroy($glyph);
    }

    /* One soft strike across — texture without killing legibility. */
    imageline($img, 8, random_int(28, 44), $width - 8, random_int(28, 44), $line);

    header('Content-Type: image/png');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Pragma: no-cache');
    imagepng($img);
    imagedestroy($img);
    exit;
}
