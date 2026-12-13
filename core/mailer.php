<?php
/*
 * AI Contribution: 50%
 * Independent Contribution: 50%
 *
 * AI-assisted sections:
 * - Rebuilt sending for a host that blocks SMTP: Brevo first, Resend if a domain exists, Gmail SMTP on XAMPP, and a copy in logs/mail.log.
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

function ask_send_mail($to, $subject, $body, $replyTo = null)
{
    $logDir = __DIR__ . '/../logs';
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0775, true);
    }
    $replyTo = ask_mail_reply_to($replyTo);
    @file_put_contents(
        $logDir . '/mail.log',
        '[' . date('Y-m-d H:i:s') . "] To: $to\nSubject: $subject"
        . ($replyTo !== '' ? "\nReply-To: $replyTo" : '')
        . "\n\n$body\n" . str_repeat('-', 60) . "\n",
        FILE_APPEND
    );

    /* Railway Hobby blocks SMTP — HTTPS APIs only on live. Brevo first (no domain). */
    if (ask_brevo_ready() && ask_brevo_send($to, $subject, $body, $replyTo)) {
        return true;
    }

    if (ask_resend_ready() && ask_resend_send($to, $subject, $body, $replyTo)) {
        return true;
    }

    /* SMTP only locally — outbound 587/465 is blocked on Railway Hobby. */
    if (ASK_IS_LOCAL && ask_smtp_ready()) {
        return ask_smtp_send($to, $subject, $body, $replyTo);
    }

    if (!ASK_IS_LOCAL) {
        error_log('Mail send failed on live host. Check BREVO_API_KEY / authorised IPs in Brevo, or RESEND_API_KEY + verified domain.');
        return false;
    }

    $headers = 'From: ' . ask_mail_from() . "\r\n"
        . "Content-Type: text/plain; charset=UTF-8\r\n";
    if ($replyTo !== '') {
        $headers .= 'Reply-To: ' . $replyTo . "\r\n";
    }

    return @mail($to, $subject, $body, $headers);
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
function ask_brevo_send($to, $subject, $body, $replyTo = '')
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
function ask_resend_send($to, $subject, $body, $replyTo = '')
{
    $data = [
        'from' => ask_mail_from(),
        'to' => [(string) $to],
        'subject' => (string) $subject,
        'text' => (string) $body,
    ];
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
function ask_smtp_send($to, $subject, $body, $replyTo = '')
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
    $payload = 'From: ' . ASK_SITE_NAME . ' <' . $from . ">\r\n"
        . 'To: <' . $to . ">\r\n"
        . ($replyTo !== '' ? 'Reply-To: <' . $replyTo . ">\r\n" : '')
        . 'Subject: ' . $safeSubject . "\r\n"
        . "MIME-Version: 1.0\r\n"
        . "Content-Type: text/plain; charset=UTF-8\r\n"
        . "\r\n"
        . str_replace("\n.", "\n..", str_replace("\n", "\r\n", str_replace(["\r\n", "\r"], "\n", $body)))
        . "\r\n.";
    $sent = $cmd($payload);
    $cmd('QUIT');
    fclose($socket);
    return strpos($sent, '250') === 0;
}
