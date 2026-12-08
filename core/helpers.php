<?php

function money($amount)
{
    return ASK_CURRENCY_SYMBOL . number_format((float) $amount, 2);
}

function slugify($text)
{
    $text = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', (string) $text), '-'));
    return $text !== '' ? $text : 'item';
}

function order_number($orderId)
{
    return 'ASK-' . str_pad((string) (int) $orderId, 4, '0', STR_PAD_LEFT);
}

/** Short reference for a print, used on the printer's order sheet and in enquiries, e.g. P012. */
function print_code($printId)
{
    return 'P' . str_pad((string) (int) $printId, 3, '0', STR_PAD_LEFT);
}

function booking_number($bookingId)
{
    return 'ASKB-' . str_pad((string) (int) $bookingId, 4, '0', STR_PAD_LEFT);
}

function ask_date($datetime)
{
    return $datetime ? date('j M Y', strtotime($datetime . (strpos((string) $datetime, 'Z') !== false || strpos((string) $datetime, '+') !== false ? '' : ' UTC'))) : '';
}

function ask_datetime($datetime)
{
    return ask_admin_datetime($datetime);
}

/** Show a stored UTC timestamp in the viewer’s local zone with a label (e.g. 14:32 GMT). */
function ask_admin_datetime($datetime, $tz = null)
{
    if (!$datetime) {
        return '';
    }
    $tz = $tz ?: (defined('ASK_ADMIN_TZ') ? ASK_ADMIN_TZ : date_default_timezone_get());
    try {
        $dt = new DateTimeImmutable($datetime, new DateTimeZone('UTC'));
        $local = $dt->setTimezone(new DateTimeZone($tz));
        return $local->format('j M Y, g:ia T');
    } catch (Throwable $e) {
        return date('j M Y, g:ia', strtotime($datetime));
    }
}

/** Common country list for signup / checkout (Ghana first). */
function ask_countries()
{
    return [
        'Ghana', 'Nigeria', 'Kenya', 'South Africa', 'United Kingdom', 'United States', 'Canada',
        'Germany', 'France', 'Netherlands', 'Belgium', 'Italy', 'Spain', 'Portugal', 'Ireland',
        'Australia', 'New Zealand', 'India', 'United Arab Emirates', 'Brazil', 'Mexico', 'Other',
    ];
}

/** Non-empty lines from a settings textarea (clients, press, etc.). */
function ask_lines($text)
{
    return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $text))));
}

/**
 * Parse credit lines as "Name" or "Name | https://…".
 * Returns list of ['name' => string, 'url' => string|null].
 */
function ask_credit_entries($text)
{
    $out = [];
    foreach (ask_lines($text) as $line) {
        $name = $line;
        $url = null;
        if (preg_match('/^(.+?)\s*\|\s*(https?:\/\/\S+)\s*$/i', $line, $m)) {
            $name = trim($m[1]);
            $url = trim($m[2]);
        }
        if ($name === '') {
            continue;
        }
        $out[] = ['name' => $name, 'url' => $url];
    }
    return $out;
}

/** CSS/JS URL that changes whenever the file does, so browsers never use a stale copy. */
function asset_url($path)
{
    $file = __DIR__ . '/../' . $path;
    return BASE_URL . $path . (is_file($file) ? '?v=' . filemtime($file) : '');
}

/* ---------- Print order fulfilment ---------- */

const ORDER_STATUSES = [
    'pending' => 'Awaiting payment',
    'paid' => 'Paid',
    'in_production' => 'Printing',
    'quality_check' => 'Quality check',
    'packed' => 'Packed',
    'shipped' => 'Out for delivery',
    'delivered' => 'Delivered',
    'on_hold' => 'On hold',
    'reprint' => 'Reprint',
    'cancelled' => 'Cancelled',
    'refunded' => 'Refunded',
    'failed' => 'Payment failed',
];

/** Steps an admin can pick for a paid order, in the order the customer sees them. */
const ORDER_ADMIN_STEPS = ['paid', 'in_production', 'packed', 'shipped', 'delivered', 'cancelled'];

/** Statuses an admin may move an order to from each status. */
const ORDER_TRANSITIONS = [
    'pending' => ['cancelled'],
    'paid' => ORDER_ADMIN_STEPS,
    'in_production' => ORDER_ADMIN_STEPS,
    'quality_check' => ORDER_ADMIN_STEPS,
    'reprint' => ORDER_ADMIN_STEPS,
    'on_hold' => ORDER_ADMIN_STEPS,
    'packed' => ORDER_ADMIN_STEPS,
    'shipped' => ORDER_ADMIN_STEPS,
    'delivered' => ['shipped'],
    'cancelled' => ['refunded', 'paid'],
    'refunded' => [],
    'failed' => [],
];

/** The step after the current one, preselected in the admin dropdown. */
function order_next_step($status)
{
    $flow = ['paid' => 'in_production', 'on_hold' => 'in_production', 'quality_check' => 'packed', 'reprint' => 'in_production',
             'in_production' => 'packed', 'packed' => 'shipped', 'shipped' => 'delivered', 'cancelled' => 'refunded'];
    return $flow[$status] ?? null;
}

/** Customer-facing progress steps. */
const ORDER_PROGRESS = [
    'paid' => 'Order received',
    'in_production' => 'Printing',
    'packed' => 'Packed',
    'shipped' => 'Out for delivery',
    'delivered' => 'Delivered',
];

function order_status_label($status)
{
    return ORDER_STATUSES[$status] ?? ucfirst((string) $status);
}

function order_progress_index($status)
{
    $map = [
        'paid' => 0, 'on_hold' => 0,
        'in_production' => 1, 'quality_check' => 1, 'reprint' => 1,
        'packed' => 2, 'shipped' => 3, 'delivered' => 4,
    ];
    return $map[$status] ?? -1;
}

/* ---------- Service bookings ---------- */

const BOOKING_STATUSES = [
    'enquiry' => 'New enquiry',
    'in_discussion' => 'In discussion',
    'awaiting_payment' => 'Payment link sent',
    'paid' => 'Paid',
    'confirmed' => 'Confirmed',
    'completed' => 'Completed',
    'declined' => 'Declined',
    'cancelled' => 'Cancelled',
];

function booking_status_label($status, $linkSentAt = null)
{
    if ($status === 'awaiting_payment' && empty($linkSentAt)) {
        return 'Awaiting payment';
    }
    return BOOKING_STATUSES[$status] ?? ucfirst((string) $status);
}

/* ---------- Print options ---------- */

const PRINT_MEDIUMS = [
    'luster' => 'Luster photo paper',
    'canvas' => 'Canvas',
    'acrylic' => 'Acrylic',
    'softcopy' => 'Softcopy (digital download)',
];

/** Preview-only moulding on the print page. Not sold — prints ship unframed. */
const PRINT_FRAMES = [
    'black' => 'Black wood',
    'oak' => 'Natural oak',
];

/** Where a print can connect on its shop page. */
const PRINT_LINK_TYPES = [
    'url' => 'A website',
    'print' => 'A shop print',
    'portfolio' => 'A portfolio page',
    'exhibition' => 'An exhibition',
    'behind' => 'A Behind The Image story',
];

function print_image_url($path)
{
    return $path ? BASE_URL . 'uploads/' . rawurlencode(basename($path)) : '';
}

/**
 * Story HTML is stored as written. Drop pasted images that only exist as
 * temporary browser blob: links — those files were never uploaded.
 */
function ask_story_body_html($html)
{
    $html = (string) $html;
    $html = preg_replace(
        '#<p>\s*<img\b[^>]*\bsrc\s*=\s*(["\'])blob:[^"\']*\1[^>]*>\s*</p>#i',
        '',
        $html
    ) ?? $html;
    return preg_replace(
        '#<img\b[^>]*\bsrc\s*=\s*(["\'])blob:[^"\']*\1[^>]*>#i',
        '',
        $html
    ) ?? $html;
}

/** Ordered homepage images from settings. There is no fixed limit. */
function ask_home_slides(array $settings = null)
{
    if ($settings === null) {
        require_once __DIR__ . '/../classes/SiteClass.php';
        $settings = (new SiteClass())->getSettings();
    }
    $raw = $settings['home_slides'] ?? '';
    $list = [];
    if ($raw !== '' && $raw !== null) {
        $decoded = json_decode((string) $raw, true);
        if (is_array($decoded)) {
            $list = $decoded;
        }
    }
    /* Fallback: legacy single hero image. */
    if (!$list && !empty($settings['hero_image'])) {
        $list = [$settings['hero_image']];
    }
    $out = [];
    foreach ($list as $file) {
        $file = basename((string) $file);
        if ($file === '') {
            continue;
        }
        $out[] = $file;
    }
    return $out;
}

/**
 * Saves an uploaded JPG/PNG/WebP into uploads/ under a random name.
 * Returns [filename, error]; filename is null when no file was chosen.
 */
function ask_store_image($file, $prefix = 'img')
{
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return [null, null];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return [null, 'The image could not be uploaded. Please try again.'];
    }
    if ($file['size'] > 15 * 1024 * 1024) {
        return [null, 'Please upload an image under 15 MB.'];
    }
    $info = @getimagesize($file['tmp_name']);
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    if (!$info || !isset($types[$info[2]])) {
        return [null, 'Please upload a JPG, PNG or WebP image.'];
    }
    $dir = __DIR__ . '/../uploads';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    $name = $prefix . '_' . bin2hex(random_bytes(8)) . '.' . $types[$info[2]];
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        return [null, 'The image could not be saved.'];
    }
    return [$name, null, image_orientation($info[0], $info[1])];
}

/** Preset files buyers can download. */
const PRESET_FILE_TYPES = ['zip', 'xmp', 'dng', 'cube', 'lrtemplate', 'dcp', 'pdf'];

/**
 * Saves a preset file into downloads/, which the web server never serves
 * directly. Returns [storedName, originalName, error].
 */
function ask_store_download($file)
{
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return [null, null, null];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return [null, null, 'The file could not be uploaded. It may be larger than the server allows (' . ini_get('upload_max_filesize') . ').'];
    }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, PRESET_FILE_TYPES, true)) {
        return [null, null, 'Please upload a ' . implode(', ', PRESET_FILE_TYPES) . ' file. For several files, zip them first.'];
    }
    $dir = ASK_DOWNLOAD_DIR;
    if (!is_dir($dir) && !@mkdir($dir, 0777, true)) {
        return [null, null, 'The downloads folder is missing and could not be created. Check that downloads/ is writable by the web server.'];
    }
    if (!is_writable($dir)) {
        @chmod($dir, 0777);
    }
    if (!is_writable($dir)) {
        return [null, null, 'The downloads folder is not writable. On XAMPP run: chmod 777 downloads'];
    }
    $name = 'preset_' . bin2hex(random_bytes(12)) . '.' . $ext;
    $dest = $dir . '/' . $name;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return [null, null, 'The file could not be saved. Check that downloads/ is writable by Apache.'];
    }
    @chmod($dest, 0666);
    $original = preg_replace('/[^A-Za-z0-9 ._-]/', '', basename($file['name'])) ?: 'preset.' . $ext;
    return [$name, $original, null];
}

const ASK_DOWNLOAD_DIR = __DIR__ . '/../downloads';
const ASK_SOFTCOPY_DIR = __DIR__ . '/../storage/softcopy';

/** Softcopy download files (image or zip). */
const SOFTCOPY_FILE_TYPES = ['jpg', 'jpeg', 'png', 'webp', 'tif', 'tiff', 'zip'];

/**
 * Short personal-use license shown before softcopy purchase and on the download page.
 * Editable later via settings if needed.
 */
function ask_softcopy_license_text()
{
    return "Personal use licence\n\n"
        . "This digital file is licensed for your personal, non-commercial use only.\n"
        . "You may print it for yourself or share it privately with family and friends.\n\n"
        . "You may not resell the file, use it in advertising, claim authorship, "
        . "or reproduce it for commercial print or stock.\n\n"
        . "© " . ASK_SITE_NAME . ". All rights reserved.";
}

/**
 * Saves a softcopy master into storage/softcopy (not web-served).
 * Returns [storedName, originalName, error].
 */
function ask_store_softcopy($file)
{
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return [null, null, null];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return [null, null, 'The softcopy file could not be uploaded. It may be larger than the server allows (' . ini_get('upload_max_filesize') . ').'];
    }
    if ($file['size'] > 80 * 1024 * 1024) {
        return [null, null, 'Please upload a softcopy file under 80 MB.'];
    }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, SOFTCOPY_FILE_TYPES, true)) {
        return [null, null, 'Please upload a JPG, PNG, WebP, TIFF or ZIP softcopy file.'];
    }
    $dir = ASK_SOFTCOPY_DIR;
    if (!is_dir($dir) && !@mkdir($dir, 0777, true)) {
        return [null, null, 'The softcopy folder is missing and could not be created. Check that storage/softcopy is writable by the web server.'];
    }
    if (!is_writable($dir)) {
        @chmod($dir, 0777);
    }
    if (!is_writable($dir)) {
        return [null, null, 'The softcopy folder is not writable. On XAMPP run: chmod 777 storage/softcopy'];
    }
    $name = 'soft_' . bin2hex(random_bytes(12)) . '.' . $ext;
    $dest = $dir . '/' . $name;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return [null, null, 'The softcopy file could not be saved. Check that storage/softcopy is writable by Apache.'];
    }
    @chmod($dest, 0666);
    $original = preg_replace('/[^A-Za-z0-9 ._-]/', '', basename($file['name'])) ?: ('softcopy.' . $ext);
    return [$name, $original, null];
}

function ask_softcopy_path($storedName)
{
    $storedName = basename((string) $storedName);
    if ($storedName === '') {
        return '';
    }
    return ASK_SOFTCOPY_DIR . '/' . $storedName;
}

/** R01, R02… short codes for presets and recipes. */
function preset_code($id)
{
    return 'R' . str_pad((string) (int) $id, 2, '0', STR_PAD_LEFT);
}

/** landscape / portrait / square from pixel size (within 5% counts as square). */
function image_orientation($width, $height)
{
    if ($height <= 0) {
        return 'landscape';
    }
    $ratio = $width / $height;
    return $ratio > 1.05 ? 'landscape' : ($ratio < 0.95 ? 'portrait' : 'square');
}

/** YouTube video id from a watch, share, shorts, live, or embed link. */
function youtube_id($url)
{
    if (preg_match('#(?:youtube\.com/(?:watch\?v=|shorts/|embed/|live/|v/)|youtu\.be/)([A-Za-z0-9_-]{6,})#', (string) $url, $m)) {
        return $m[1];
    }
    return '';
}

/** Public YouTube watch page, or '' if the link is not YouTube. */
function youtube_watch_url($url)
{
    $id = youtube_id($url);
    return $id === '' ? '' : 'https://www.youtube.com/watch?v=' . $id;
}

/** Still frame hosted by YouTube, or '' if the link is not YouTube. */
function youtube_thumb_url($url)
{
    $id = youtube_id($url);
    return $id === '' ? '' : 'https://i.ytimg.com/vi/' . $id . '/hqdefault.jpg';
}

/** http(s) address, adding https when a pasted link has no scheme. Empty when it is not a web address. */
function ask_http_url($url)
{
    $url = trim((string) $url);
    if ($url === '') {
        return '';
    }
    if (!preg_match('#^https?://#i', $url)) {
        $url = 'https://' . $url;
    }
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        return '';
    }
    $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
    $host = (string) parse_url($url, PHP_URL_HOST);
    if (!in_array($scheme, ['http', 'https'], true) || $host === '') {
        return '';
    }
    return $url;
}

/** @return array{user: string, id: string}|null */
function tiktok_video($url)
{
    if (preg_match('#tiktok\.com/@([\w.\-]+)/video/(\d+)#', (string) $url, $m)) {
        return ['user' => $m[1], 'id' => $m[2]];
    }
    if (preg_match('#tiktok\.com/(?:embed(?:/v2)?|v)/(\d+)#', (string) $url, $m)) {
        return ['user' => '', 'id' => $m[1]];
    }
    return null;
}

/** @return array{kind: string, code: string}|null */
function instagram_video($url)
{
    if (preg_match('#instagram\.com/(reel|reels|p|tv)/([A-Za-z0-9_-]+)#', (string) $url, $m)) {
        return ['kind' => $m[1] === 'reels' ? 'reel' : $m[1], 'code' => $m[2]];
    }
    return null;
}

/** Share links from the apps hide the video id until the site redirects. */
function now_link_is_short($url)
{
    $host = strtolower((string) parse_url($url, PHP_URL_HOST));
    $host = preg_replace('/^www\./', '', $host);
    $path = (string) parse_url($url, PHP_URL_PATH);
    if (in_array($host, ['vm.tiktok.com', 'vt.tiktok.com'], true)) {
        return true;
    }
    if ($host === 'tiktok.com' && preg_match('#^/t/#', $path)) {
        return true;
    }
    return $host === 'instagram.com' && preg_match('#^/share/#', $path);
}

/** Follow a TikTok or Instagram share link to the video address. Other links are unchanged. */
function now_expand_link($url)
{
    $url = ask_http_url($url);
    if ($url === '' || !now_link_is_short($url) || !function_exists('curl_init')) {
        return $url;
    }
    $ch = curl_init($url);
    $opts = [
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 5,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_USERAGENT => 'Mozilla/5.0',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_WRITEFUNCTION => static function ($ch, $data) {
            return 0;
        },
    ];
    if (defined('CURLPROTO_HTTP') && defined('CURLPROTO_HTTPS')) {
        $opts[CURLOPT_PROTOCOLS] = CURLPROTO_HTTP | CURLPROTO_HTTPS;
        if (defined('CURLOPT_REDIR_PROTOCOLS')) {
            $opts[CURLOPT_REDIR_PROTOCOLS] = CURLPROTO_HTTP | CURLPROTO_HTTPS;
        }
    }
    curl_setopt_array($ch, $opts);
    curl_exec($ch);
    $final = curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
    curl_close($ch);
    $final = ask_http_url(is_string($final) ? $final : '');
    return $final !== '' ? $final : $url;
}

/**
 * Public address for a Narrating Our Waka film.
 * YouTube, TikTok, Instagram, and Vimeo are cleaned up. Any other web link is kept.
 */
function now_film_href($url)
{
    $url = ask_http_url($url);
    if ($url === '') {
        return '';
    }
    if (preg_match('#youtube\.com/shorts/([A-Za-z0-9_-]{6,})#', $url, $m)) {
        return 'https://www.youtube.com/shorts/' . $m[1];
    }
    $youtube = youtube_watch_url($url);
    if ($youtube !== '') {
        return $youtube;
    }
    $tiktok = tiktok_video($url);
    if ($tiktok) {
        return $tiktok['user'] !== ''
            ? 'https://www.tiktok.com/@' . $tiktok['user'] . '/video/' . $tiktok['id']
            : 'https://www.tiktok.com/embed/v2/' . $tiktok['id'];
    }
    $instagram = instagram_video($url);
    if ($instagram) {
        return 'https://www.instagram.com/' . $instagram['kind'] . '/' . $instagram['code'] . '/';
    }
    if (preg_match('#vimeo\.com/(?:video/)?(\d+)#', $url, $m)) {
        return 'https://vimeo.com/' . $m[1];
    }
    return $url;
}

/** Embeddable player URL for a YouTube or Vimeo link, or '' if not recognised. */
function video_embed_url($url)
{
    $youtube = youtube_id($url);
    if ($youtube !== '') {
        return 'https://www.youtube-nocookie.com/embed/' . $youtube;
    }
    if (preg_match('#vimeo\.com/(?:video/)?(\d+)#', (string) $url, $m)) {
        return 'https://player.vimeo.com/video/' . $m[1];
    }
    return '';
}

/**
 * How a Narrating Our Waka film plays on the page.
 * @return array{type: string, src: string, shape: string}
 */
function now_player($url)
{
    $watch = now_film_href($url);
    $embed = video_embed_url($watch);
    $shape = 'wide';
    if (preg_match('#youtube\.com/shorts/#', $watch)) {
        $shape = 'tall';
    }
    if ($embed !== '') {
        return ['type' => 'iframe', 'src' => $embed, 'shape' => $shape];
    }
    $tiktok = tiktok_video($watch);
    if ($tiktok) {
        return ['type' => 'iframe', 'src' => 'https://www.tiktok.com/embed/v2/' . $tiktok['id'], 'shape' => 'tall'];
    }
    $instagram = instagram_video($watch);
    if ($instagram) {
        return [
            'type' => 'iframe',
            'src' => 'https://www.instagram.com/' . $instagram['kind'] . '/' . $instagram['code'] . '/embed',
            'shape' => $instagram['kind'] === 'p' ? 'post' : 'tall',
        ];
    }
    if (preg_match('#\.(mp4|webm|ogg)(?:$|\?)#i', $watch)) {
        return ['type' => 'video', 'src' => $watch, 'shape' => 'wide'];
    }
    return ['type' => 'link', 'src' => $watch, 'shape' => 'wide'];
}

/** The print's photo, or a toned placeholder at the right shape until a photo is uploaded. */
function print_visual(array $print, $class = '')
{
    $ratio = ['portrait' => '4 / 5', 'square' => '1 / 1'][$print['orientation'] ?? ''] ?? '3 / 2';
    if (!empty($print['image'])) {
        return '<img class="print-img ' . e($class) . '" src="' . e(print_image_url($print['image'])) . '" alt="' . e($print['title'])
            . '" style="aspect-ratio:' . $ratio . '" loading="lazy">';
    }
    $tone = (int) ($print['print_id'] ?? 0) % 5;
    return '<div class="print-img placeholder tone-' . $tone . ' ' . e($class) . '" style="aspect-ratio:' . $ratio . '" role="img" aria-label="'
        . e($print['title']) . ' (photo coming soon)"><span>' . e($print['code'] ?? '') . '</span></div>';
}

/** Stroke icon for a known social network. The name stays in the link label. */
function ask_social_icon($label)
{
    $key = strtolower(preg_replace('/[^a-z]/i', '', (string) $label));
    $svg = [
        'instagram' => '<rect x="3.5" y="3.5" width="17" height="17" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.2" cy="6.8" r=".9" fill="currentColor" stroke="none"/>',
        'tiktok' => '<path d="M9 17.6a2.8 2.8 0 1 0 2.8-2.8V6.2"/><path d="M11.8 6.2c.7 2.3 2.3 3.7 4.6 3.9"/>',
        'pinterest' => '<circle cx="12" cy="12" r="8"/><path d="M9.4 17.4c.4-1.3.9-2.8 1.1-3.8.1-.5-.1-.9-.4-1.2-.6-.4-1-1-1-1.7 0-1.5 1.2-2.6 2.9-2.6 1.5 0 2.5 1 2.5 2.3 0 1.7-.9 3-2.3 3-.5 0-1-.3-1.2-.7"/>',
        'linkedin' => '<rect x="3.5" y="3.5" width="17" height="17" rx="2"/><path d="M8 10.5V17M8 7.4h.01M12 17v-3.8a2 2 0 0 1 4 0V17"/>',
        'email' => '<rect x="3.5" y="5.5" width="17" height="13" rx="2"/><path d="M4 7l8 6 8-6"/>',
    ];
    $inner = $svg[$key] ?? '<circle cx="12" cy="12" r="8"/><path d="M9 12h6M12 9l3 3-3 3"/>';
    return '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">' . $inner . '</svg>';
}
