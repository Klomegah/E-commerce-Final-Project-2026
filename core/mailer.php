<?php
/*
 * AI Contribution: 50%
 * Independent Contribution: 50%
 *
 * AI-assisted sections:
 * - Rebuilt sending for a host that blocks SMTP: Brevo first, Resend if a domain exists, Gmail SMTP on XAMPP, and a copy in logs/mail.log.
 * - Customer mail can include an HTML card (paper, charcoal, brass) with the plain-text copy kept as the fallback.
 *
 * Independent thought and direction:
 * - CrownCare sent mail with SMTP from mail_config.php. I kept that for localhost and filled smtp_config.php myself.
 * - Railway blocked SMTP, and I could not pay for a domain. I opened Brevo, verified the studio sender, and put BREVO_API_KEY and BREVO_FROM on the host.
 * - Password reset, activation, and order mail all go through this file. I tested each one when the inbox stayed empty.
 */

/**
 * Sends email through HTTPS APIs (works on Railway Hobby) or SMTP (local).
 * Prefer Brevo when you have no custom domain; Resend once a domain is verified.
 * Always logs a copy to logs/mail.log for debugging — customers never see that file.
 *
 * Optional $replyTo: only for threads that should be answerable (orders, enquiries).
 * Leave empty for no-reply style mail (password reset, download links).
 */

function ask_mail_setting($name, $default = '')
{
    $env = getenv($name);
    if (is_string($env) && trim($env) !== '') {
        return trim($env);
    }
    if (defined($name)) {
        $value = constant($name);
        if (is_string($value) && trim($value) !== '') {
            return trim($value);
        }
        if (is_int($value)) {
            return $value;
        }
    }
    return $default;
}

function ask_brevo_ready()
{
    $key = ask_mail_setting('BREVO_API_KEY');
    return $key !== '' && strpos($key, 'xkeysib-') === 0;
}

function ask_resend_ready()
{
    $key = ask_mail_setting('RESEND_API_KEY');
    return $key !== '' && strpos($key, 're_') === 0;
}

function ask_smtp_ready()
{
    $host = ask_mail_setting('SMTP_HOST');
    $pass = ask_mail_setting('SMTP_PASS');
    return $host !== ''
        && $pass !== ''
        && $pass !== 'your_gmail_app_password';
}

/** Returns [displayName, email] from "Name <email>" or a bare address. */
function ask_mail_from_parts()
{
    $raw = ask_mail_setting('BREVO_FROM');
    if ($raw === '') {
        $raw = ask_mail_setting('RESEND_FROM');
    }
    if ($raw === '') {
        $smtpFrom = ask_mail_setting('SMTP_FROM', ASK_CONTACT_EMAIL);
        $raw = $smtpFrom !== '' ? $smtpFrom : ASK_CONTACT_EMAIL;
    }

    $name = ASK_SITE_NAME;
    $email = ASK_CONTACT_EMAIL;
    if (preg_match('/^\s*(.*?)\s*<\s*([^>]+)\s*>\s*$/', $raw, $m)) {
        if (trim($m[1]) !== '') {
            $name = trim($m[1]);
        }
        $email = trim($m[2]);
    } elseif (filter_var(trim($raw), FILTER_VALIDATE_EMAIL)) {
        $email = trim($raw);
    }

    return [$name, $email];
}

function ask_mail_from()
{
    [$name, $email] = ask_mail_from_parts();
    return $name . ' <' . $email . '>';
}

function ask_mail_reply_to($replyTo)
{
    $replyTo = trim((string) $replyTo);
    if ($replyTo === '' || !filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
        return '';
    }
    return $replyTo;
}

function ask_mail_e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Customer-facing card. Keys: eyebrow, title, paragraphs[], rows[][label, value],
 * note, button [label, url], footnote, preheader.
 * Returns [plain text, html].
 */
function ask_email_card(array $card)
{
    $paragraphs = array_values(array_filter($card['paragraphs'] ?? [], function ($p) {
        return trim((string) $p) !== '';
    }));
    $rows = $card['rows'] ?? [];
    $note = trim((string) ($card['note'] ?? ''));
    $button = $card['button'] ?? null;
    $footnote = trim((string) ($card['footnote'] ?? ''));

    $plain = [];
    if (!empty($card['title'])) {
        $plain[] = $card['title'];
        $plain[] = '';
    }
    foreach ($paragraphs as $p) {
        $plain[] = $p;
        $plain[] = '';
    }
    foreach ($rows as $row) {
        $plain[] = $row[0] . ': ' . $row[1];
    }
    if ($rows) {
        $plain[] = '';
    }
    if ($note !== '') {
        $plain[] = $note;
        $plain[] = '';
    }
    if (is_array($button) && !empty($button[1])) {
        $plain[] = ($button[0] ?? 'Open') . ':';
        $plain[] = $button[1];
        $plain[] = '';
    }
    if ($footnote !== '') {
        $plain[] = $footnote;
        $plain[] = '';
    }
    $plain[] = ASK_SITE_NAME;

    $paras = '';
    foreach ($paragraphs as $p) {
        $paras .= '<p style="margin:0 0 16px;font-size:16px;line-height:1.65;color:#3c3934;">' . ask_mail_e($p) . '</p>';
    }
    $rowHtml = '';
    if ($rows) {
        $rowHtml = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:4px 0 20px;border-collapse:collapse;">';
        foreach ($rows as $row) {
            $rowHtml .= '<tr>'
                . '<td style="padding:11px 0;border-top:1px solid #efe6d8;font-size:14px;line-height:1.4;color:#161513;">' . ask_mail_e($row[0]) . '</td>'
                . '<td align="right" style="padding:11px 0 11px 12px;border-top:1px solid #efe6d8;font-size:14px;line-height:1.4;color:#161513;white-space:nowrap;">' . ask_mail_e($row[1]) . '</td>'
                . '</tr>';
        }
        $rowHtml .= '</table>';
    }
    $noteHtml = '';
    if ($note !== '') {
        $noteHtml = '<p style="margin:0 0 20px;padding:14px 16px;background:#F4F1EB;border-radius:14px;font-size:15px;line-height:1.55;color:#3c3934;">'
            . nl2br(ask_mail_e($note)) . '</p>';
    }
    $buttonHtml = '';
    if (is_array($button) && !empty($button[0]) && !empty($button[1])) {
        $url = ask_mail_e($button[1]);
        $buttonHtml = '<table role="presentation" cellpadding="0" cellspacing="0" style="margin:6px 0 16px;"><tr>'
            . '<td style="border-radius:999px;background:#1E1E1E;">'
            . '<a href="' . $url . '" style="display:inline-block;padding:14px 26px;font-family:Georgia,\'Iowan Old Style\',serif;font-size:15px;color:#F4F1EB;text-decoration:none;border-radius:999px;">'
            . ask_mail_e($button[0]) . '</a></td></tr></table>'
            . '<p style="margin:0 0 4px;font-size:12px;line-height:1.5;color:#8d867c;word-break:break-all;">Or paste this link<br>'
            . '<a href="' . $url . '" style="color:#8a6a32;text-decoration:underline;">' . $url . '</a></p>';
    }
    $footHtml = $footnote !== ''
        ? '<p style="margin:22px 0 0;font-size:13px;line-height:1.55;color:#8d867c;">' . ask_mail_e($footnote) . '</p>'
        : '';
    $pre = ask_mail_e($card['preheader'] ?? ($paragraphs[0] ?? ASK_SITE_NAME));
    $eyebrow = ask_mail_e($card['eyebrow'] ?? '');
    $title = ask_mail_e($card['title'] ?? '');

    $html = '<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>'
        . '<body style="margin:0;padding:0;background:#F4F1EB;">'
        . '<div style="display:none;max-height:0;overflow:hidden;opacity:0;">' . $pre . '</div>'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F4F1EB;">'
        . '<tr><td align="center" style="padding:28px 14px;">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background:#fffdf8;border:1px solid #e6dccb;border-radius:20px;">'
        . '<tr><td style="background:#1E1E1E;padding:26px 28px 22px;text-align:center;border-radius:20px 20px 0 0;">'
        . '<div style="font-family:Georgia,serif;font-size:18px;line-height:1;color:#C6A66A;">&#9678;</div>'
        . '<div style="margin-top:10px;font-family:Georgia,serif;font-size:13px;letter-spacing:3.5px;color:#F4F1EB;">' . ask_mail_e(strtoupper(ASK_SITE_NAME)) . '</div>'
        . '<div style="margin-top:8px;font-family:Georgia,serif;font-size:12px;color:#E8D9B8;">prints &amp; sittings · ' . ask_mail_e(ASK_LOCATION) . '</div>'
        . '</td></tr>'
        . '<tr><td style="padding:30px 28px 8px;font-family:Georgia,\'Iowan Old Style\',serif;color:#161513;">'
        . ($eyebrow !== '' ? '<p style="margin:0 0 8px;font-size:11px;letter-spacing:1.6px;text-transform:uppercase;color:#A8894A;">' . $eyebrow . '</p>' : '')
        . ($title !== '' ? '<h1 style="margin:0 0 16px;font-size:28px;line-height:1.15;font-weight:normal;color:#161513;">' . $title . '</h1>' : '')
        . $paras . $rowHtml . $noteHtml . $buttonHtml . $footHtml
        . '</td></tr>'
        . '<tr><td style="padding:8px 28px 26px;text-align:center;font-family:Georgia,serif;font-size:12px;line-height:1.5;color:#a39b90;">'
        . ask_mail_e(ASK_OWNER_NAME) . ' · ' . ask_mail_e(ASK_SITE_NAME)
        . '</td></tr></table></td></tr></table></body></html>';

    return [trim(implode("\n", $plain)), $html];
}

/** Sends a customer card: plain text for old inboxes, HTML for the rest. */
function ask_send_card($to, $subject, array $card, $replyTo = null)
{
    [$plain, $html] = ask_email_card($card);
    return ask_send_mail($to, $subject, $plain, $replyTo, $html);
}

function ask_send_mail($to, $subject, $body, $replyTo = null, $html = '')
{
    $logDir = __DIR__ . '/../logs';
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0775, true);
    }
    $replyTo = ask_mail_reply_to($replyTo);
    $html = (string) $html;
    @file_put_contents(
        $logDir . '/mail.log',
        '[' . date('Y-m-d H:i:s') . "] To: $to\nSubject: $subject"
        . ($replyTo !== '' ? "\nReply-To: $replyTo" : '')
        . "\n\n$body\n" . str_repeat('-', 60) . "\n",
        FILE_APPEND
    );

    /* Railway Hobby blocks SMTP — HTTPS APIs only on live. Brevo first (no domain). */
    if (ask_brevo_ready() && ask_brevo_send($to, $subject, $body, $replyTo, $html)) {
        return true;
    }

    if (ask_resend_ready() && ask_resend_send($to, $subject, $body, $replyTo, $html)) {
        return true;
    }

    /* Gmail SMTP stays in the code. It sends only when ASK_USE_GMAIL_SMTP is turned on. */
    if (ASK_IS_LOCAL && defined('ASK_USE_GMAIL_SMTP') && ASK_USE_GMAIL_SMTP && ask_smtp_ready()) {
        return ask_smtp_send($to, $subject, $body, $replyTo, $html);
    }

    if (!ASK_IS_LOCAL) {
        error_log('Mail send failed on live host. Check BREVO_API_KEY / authorised IPs in Brevo, or RESEND_API_KEY + verified domain.');
        return false;
    }

    $headers = 'From: ' . ask_mail_from() . "\r\nMIME-Version: 1.0\r\n";
    $payload = $body;
    if ($html !== '') {
        $boundary = 'ask_' . bin2hex(random_bytes(8));
        $headers .= 'Content-Type: multipart/alternative; boundary="' . $boundary . "\"\r\n";
        $payload = "--$boundary\r\nContent-Type: text/plain; charset=UTF-8\r\n\r\n$body\r\n"
            . "--$boundary\r\nContent-Type: text/html; charset=UTF-8\r\n\r\n$html\r\n"
            . "--$boundary--";
    } else {
        $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
    }
    if ($replyTo !== '') {
        $headers .= 'Reply-To: ' . $replyTo . "\r\n";
    }

    return @mail($to, $subject, $payload, $headers);
}

/** POST JSON; returns [ok, statusCode, body]. Prefers curl, falls back to streams. */
function ask_http_json_post($url, array $headers, $payload)
{
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 30,
        ]);
        $response = curl_exec($ch);
        $curlError = curl_error($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($response === false) {
            return [false, 0, $curlError];
        }
        return [true, $status, (string) $response];
    }

    $headerLines = implode("\r\n", $headers);
    $ctx = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => $headerLines . "\r\n",
            'content' => $payload,
            'timeout' => 30,
            'ignore_errors' => true,
        ],
    ]);
    $response = @file_get_contents($url, false, $ctx);
    $status = 0;
    if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
        $status = (int) $m[1];
    }
    if ($response === false) {
        return [false, $status, 'HTTP stream request failed'];
    }
    return [true, $status, (string) $response];
}

/** Brevo HTTPS API — verify a Gmail sender; no custom domain required. */
function ask_brevo_send($to, $subject, $body, $replyTo = '', $html = '')
{
    [$name, $email] = ask_mail_from_parts();
    $data = [
        'sender' => [
            'name' => $name,
            'email' => $email,
        ],
        'to' => [
            ['email' => (string) $to],
        ],
        'subject' => (string) $subject,
        'textContent' => (string) $body,
    ];
    if ($html !== '') {
        $data['htmlContent'] = (string) $html;
    }
    if ($replyTo !== '') {
        $data['replyTo'] = ['email' => $replyTo];
    }

    $payload = json_encode($data);
    if ($payload === false) {
        error_log('Brevo encode failed');
        return false;
    }

    [$ok, $status, $response] = ask_http_json_post(
        'https://api.brevo.com/v3/smtp/email',
        [
            'api-key: ' . ask_mail_setting('BREVO_API_KEY'),
            'Content-Type: application/json',
            'Accept: application/json',
        ],
        $payload
    );

    if (!$ok) {
        error_log('Brevo request failed: ' . $response);
        return false;
    }
    if ($status < 200 || $status >= 300) {
        error_log('Brevo send failed (' . $status . '): ' . $response);
        return false;
    }
    return true;
}

/** Sends through Resend HTTPS API (needs a verified domain for real customers). */
function ask_resend_send($to, $subject, $body, $replyTo = '', $html = '')
{
    $data = [
        'from' => ask_mail_from(),
        'to' => [(string) $to],
        'subject' => (string) $subject,
        'text' => (string) $body,
    ];
    if ($html !== '') {
        $data['html'] = (string) $html;
    }
    if ($replyTo !== '') {
        $data['reply_to'] = $replyTo;
    }
    $payload = json_encode($data);
    if ($payload === false) {
        error_log('Resend encode failed');
        return false;
    }

    [$ok, $status, $response] = ask_http_json_post(
        'https://api.resend.com/emails',
        [
            'Authorization: Bearer ' . ask_mail_setting('RESEND_API_KEY'),
            'Content-Type: application/json',
            'Accept: application/json',
        ],
        $payload
    );

    if (!$ok) {
        error_log('Resend request failed: ' . $response);
        return false;
    }
    if ($status < 200 || $status >= 300) {
        error_log('Resend send failed (' . $status . '): ' . $response);
        return false;
    }
    return true;
}

/** Sends through SMTP (Gmail or any host). Blocked on Railway Hobby — use Brevo/Resend there. */
function ask_smtp_send($to, $subject, $body, $replyTo = '', $html = '')
{
    $host = ask_mail_setting('SMTP_HOST', 'smtp.gmail.com');
    $port = (int) ask_mail_setting('SMTP_PORT', 587);
    $user = (string) ask_mail_setting('SMTP_USER', ASK_CONTACT_EMAIL);
    $pass = (string) ask_mail_setting('SMTP_PASS');
    $from = ask_mail_setting('SMTP_FROM', ASK_CONTACT_EMAIL);
    $remote = ($port === 465 ? 'ssl://' : 'tcp://') . $host . ':' . $port;
    $socket = @stream_socket_client($remote, $errno, $errstr, 20, STREAM_CLIENT_CONNECT);
    if (!$socket) {
        error_log('SMTP connect failed: ' . $errstr);
        return false;
    }
    stream_set_timeout($socket, 20);

    $read = function () use ($socket) {
        $data = '';
        while (($line = fgets($socket, 515)) !== false) {
            $data .= $line;
            if (isset($line[3]) && $line[3] === ' ') {
                break;
            }
        }
        return $data;
    };
    $cmd = function ($command) use ($socket, $read) {
        fwrite($socket, $command . "\r\n");
        return $read();
    };

    $read();
    $cmd('EHLO askphotos');
    if ($port !== 465) {
        $cmd('STARTTLS');
        if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            fclose($socket);
            error_log('SMTP TLS failed');
            return false;
        }
        $cmd('EHLO askphotos');
    }
    if ($user !== '') {
        $cmd('AUTH LOGIN');
        $cmd(base64_encode($user));
        $auth = $cmd(base64_encode($pass));
        if (strpos($auth, '235') !== 0) {
            fclose($socket);
            error_log('SMTP login failed');
            return false;
        }
    }

    $cmd('MAIL FROM:<' . $from . '>');
    $cmd('RCPT TO:<' . $to . '>');
    $cmd('DATA');
    $safeSubject = str_replace(["\r", "\n"], '', $subject);
    $normalize = function ($text) {
        return str_replace("\n.", "\n..", str_replace("\n", "\r\n", str_replace(["\r\n", "\r"], "\n", $text)));
    };
    $mime = "MIME-Version: 1.0\r\n";
    if ($html !== '') {
        $boundary = 'ask_' . bin2hex(random_bytes(8));
        $mime .= 'Content-Type: multipart/alternative; boundary="' . $boundary . "\"\r\n\r\n"
            . "--$boundary\r\nContent-Type: text/plain; charset=UTF-8\r\n\r\n" . $normalize($body) . "\r\n"
            . "--$boundary\r\nContent-Type: text/html; charset=UTF-8\r\n\r\n" . $normalize($html) . "\r\n"
            . "--$boundary--";
    } else {
        $mime .= "Content-Type: text/plain; charset=UTF-8\r\n\r\n" . $normalize($body);
    }
    $payload = 'From: ' . ASK_SITE_NAME . ' <' . $from . ">\r\n"
        . 'To: <' . $to . ">\r\n"
        . ($replyTo !== '' ? 'Reply-To: <' . $replyTo . ">\r\n" : '')
        . 'Subject: ' . $safeSubject . "\r\n"
        . $mime
        . "\r\n.";
    $sent = $cmd($payload);
    $cmd('QUIT');
    fclose($socket);
    return strpos($sent, '250') === 0;
}
