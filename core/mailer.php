<?php

/**
 * Sends a plain email with PHP mail(). Every message is also written to
 * logs/mail.log so emails can be read on XAMPP, where mail() usually fails.
 * Returns true only if mail() accepted the message.
 */

function ask_send_mail($to, $subject, $body)
{
    $logDir = __DIR__ . '/../logs';
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0775, true);
    }
    @file_put_contents(
        $logDir . '/mail.log',
        '[' . date('Y-m-d H:i:s') . "] To: $to\nSubject: $subject\n\n$body\n" . str_repeat('-', 60) . "\n",
        FILE_APPEND
    );

    $host = getenv('SMTP_HOST');
    if (is_string($host) && trim($host) !== '') {
        return ask_smtp_send($to, $subject, $body);
    }

    $headers = 'From: ' . ASK_SITE_NAME . ' <' . ASK_CONTACT_EMAIL . ">\r\n"
        . "Content-Type: text/plain; charset=UTF-8\r\n";

    return @mail($to, $subject, $body, $headers);
}

/** Sends through SMTP when SMTP_HOST is set. Local XAMPP keeps using mail(). */
function ask_smtp_send($to, $subject, $body)
{
    $host = trim((string) getenv('SMTP_HOST'));
    $port = (int) (getenv('SMTP_PORT') ?: 587);
    $user = (string) getenv('SMTP_USER');
    $pass = (string) getenv('SMTP_PASS');
    $from = trim((string) (getenv('SMTP_FROM') ?: ASK_CONTACT_EMAIL));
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
