<?php
/**
 * E-posta gönderimi: ayarlarda SMTP varsa SMTP, yoksa mail().
 */
defined('GRANITE') || exit;

function clean_header(string $value): string
{
    return trim(preg_replace('/[\r\n\0]+/', ' ', $value));
}

function send_mail(string $to, string $subject, string $body, string $replyTo = ''): bool
{
    $from = clean_header((string) cfg('mail_from', ''));
    $to = clean_header($to);
    if (!filter_var($to, FILTER_VALIDATE_EMAIL) || !filter_var($from, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    $fromName = mb_encode_mimeheader((string) cfg('site_name', 'GRANITE'), 'UTF-8', 'B');
    $encodedSubject = mb_encode_mimeheader(clean_header($subject), 'UTF-8', 'B');
    $headers = [
        'From: ' . $fromName . ' <' . $from . '>',
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: 8bit',
    ];
    $replyTo = clean_header($replyTo);
    if ($replyTo !== '' && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
        $headers[] = 'Reply-To: ' . $replyTo;
    }
    $body = preg_replace('/\r\n|\r|\n/', "\r\n", $body);

    $smtp = (array) cfg('smtp', []);
    if (!empty($smtp['host'])) {
        $message = implode("\r\n", array_merge($headers, [
            'To: <' . $to . '>',
            'Subject: ' . $encodedSubject,
            'Date: ' . date('r'),
            'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . substr(strrchr($from, '@'), 1) . '>',
        ])) . "\r\n\r\n" . $body;
        return smtp_send($smtp, $from, $to, $message);
    }

    if (!function_exists('mail')) {
        return false;
    }
    return @mail($to, $encodedSubject, $body, implode("\r\n", $headers), '-f' . $from);
}

function smtp_send(array $smtp, string $from, string $to, string $message): bool
{
    $secure = strtolower((string) ($smtp['secure'] ?? ''));
    $port = (int) ($smtp['port'] ?? ($secure === 'ssl' ? 465 : 587));
    $remote = ($secure === 'ssl' ? 'ssl://' : 'tcp://') . $smtp['host'] . ':' . $port;
    $socket = @stream_socket_client($remote, $errno, $error, 12);
    if (!$socket) {
        return false;
    }
    stream_set_timeout($socket, 12);

    $command = function (?string $line, array $expect) use ($socket): bool {
        if ($line !== null) {
            fwrite($socket, $line . "\r\n");
        }
        $reply = '';
        while (($row = fgets($socket, 1024)) !== false) {
            $reply = $row;
            if (strlen($row) < 4 || $row[3] === ' ') {
                break;
            }
        }
        return in_array((int) substr($reply, 0, 3), $expect, true);
    };

    $hello = 'EHLO ' . (preg_replace('/[^A-Za-z0-9\.\-]/', '', $_SERVER['SERVER_NAME'] ?? '') ?: 'localhost');
    $ok = $command(null, [220]) && $command($hello, [250]);
    if ($ok && $secure === 'tls') {
        $ok = $command('STARTTLS', [220])
            && @stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)
            && $command($hello, [250]);
    }
    if ($ok && ($smtp['user'] ?? '') !== '') {
        $ok = $command('AUTH LOGIN', [334])
            && $command(base64_encode((string) $smtp['user']), [334])
            && $command(base64_encode((string) ($smtp['pass'] ?? '')), [235]);
    }
    $ok = $ok
        && $command('MAIL FROM:<' . $from . '>', [250])
        && $command('RCPT TO:<' . $to . '>', [250, 251])
        && $command('DATA', [354]);
    if ($ok) {
        // Satır başındaki noktaları kaçır (SMTP kuralı).
        $message = preg_replace('/^\./m', '..', $message);
        $ok = $command($message . "\r\n.", [250]);
    }
    $command('QUIT', [221]);
    fclose($socket);
    return $ok;
}
