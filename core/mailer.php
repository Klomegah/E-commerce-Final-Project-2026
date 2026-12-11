<?php

/**
 * Sends email through Resend (HTTPS — works on Railway Hobby) or SMTP (local).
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

function ask_mail_from()
{
    $resendFrom = ask_mail_setting('RESEND_FROM');
    if ($resendFrom !== '') {
        return $resendFrom;
    }
    $smtpFrom = ask_mail_setting('SMTP_FROM', ASK_CONTACT_EMAIL);
    if ($smtpFrom !== '') {
        if (strpos($smtpFrom, '<') !== false) {
            return $smtpFrom;
        }
        return ASK_SITE_NAME . ' <' . $smtpFrom . '>';
    }
    /* Resend test sender — works before you verify a custom domain. */
    return ASK_SITE_NAME . ' <onboarding@resend.dev>';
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

    /* Railway Hobby blocks SMTP — Resend (HTTPS) is the live path. */
    if (ask_resend_ready()) {
        return ask_resend_send($to, $subject, $body, $replyTo);
    }

    if (ask_smtp_ready()) {
        return ask_smtp_send($to, $subject, $body, $replyTo);
    }

    if (!ASK_IS_LOCAL) {
        error_log('Mail not configured on live host. Set RESEND_API_KEY (Railway Hobby) or use Pro + SMTP.');
        return false;
    }

    $headers = 'From: ' . ASK_SITE_NAME . ' <' . ASK_CONTACT_EMAIL . ">\r\n"
        . "Content-Type: text/plain; charset=UTF-8\r\n";
    if ($replyTo !== '') {
        $headers .= 'Reply-To: ' . $replyTo . "\r\n";
    }

    return @mail($to, $subject, $body, $headers);
}

/** Sends through Resend HTTPS API (works on Railway Free/Hobby). */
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

    $ch = curl_init('https://api.resend.com/emails');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . ask_mail_setting('RESEND_API_KEY'),
            'Content-Type: application/json',
            'Accept: application/json',
        ],
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 30,
    ]);
    $response = curl_exec($ch);
    $curlError = curl_error($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($response === false) {
        error_log('Resend cURL error: ' . $curlError);
        return false;
    }
    if ($status < 200 || $status >= 300) {
        error_log('Resend send failed (' . $status . '): ' . $response);
        return false;
    }
    return true;
}

/** Sends through SMTP (Gmail or any host). Blocked on Railway Hobby — use Resend there. */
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
