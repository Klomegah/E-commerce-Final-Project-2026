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

    $headers = 'From: ' . ASK_SITE_NAME . ' <' . ASK_CONTACT_EMAIL . ">\r\n"
        . "Content-Type: text/plain; charset=UTF-8\r\n";

    return @mail($to, $subject, $body, $headers);
}
