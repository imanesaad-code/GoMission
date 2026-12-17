<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

/**
 * Envoi d'e-mails.
 *  - Si smtp_host est renseigné (config.local.php) : envoi SMTP réel (STARTTLS / SSL / sans chiffrement, AUTH LOGIN).
 *  - Sinon : le message est écrit dans App/Storage/mails/*.eml (« boîte d'envoi locale ») — utile en XAMPP sans serveur SMTP.
 * Retourne 'smtp' | 'outbox' | 'error'.
 */
function mail_outbox_dir(): string
{
    return (string)(cfg('mail_dir') ?: __DIR__ . '/../Storage/mails');
}

function build_mime(string $to, string $subject, string $body): string
{
    $from = (string)(cfg('mail_from') ?: 'no-reply@gomission.local');
    $fromName = (string)(cfg('mail_from_name') ?: 'GoMission');
    $clean = fn(string $s) => str_replace(["\r", "\n"], ' ', $s);
    $h = [
        'Date: ' . date('r'),
        'From: =?UTF-8?B?' . base64_encode($clean($fromName)) . '?= <' . $clean($from) . '>',
        'To: ' . $clean($to),
        'Subject: =?UTF-8?B?' . base64_encode($clean($subject)) . '?=',
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: base64',
        'Message-ID: <' . bin2hex(random_bytes(8)) . '@gomission>',
    ];
    return implode("\r\n", $h) . "\r\n\r\n" . chunk_split(base64_encode($body));
}

function smtp_expect($fp, array $codes): string
{
    $resp = '';
    while (($line = fgets($fp, 1024)) !== false) {
        $resp .= $line;
        if (strlen($line) >= 4 && $line[3] === ' ') break;
    }
    $code = (int)substr($resp, 0, 3);
    if (!in_array($code, $codes, true)) throw new RuntimeException('SMTP : réponse inattendue : ' . trim($resp));
    return $resp;
}

function smtp_send(string $to, string $subject, string $body): void
{
    $host = (string)cfg('smtp_host'); $port = (int)(cfg('smtp_port') ?: 587);
    $secure = (string)(cfg('smtp_secure') ?: 'tls'); // tls (STARTTLS) | ssl | none
    $remote = ($secure === 'ssl' ? 'ssl://' : '') . $host . ':' . $port;
    $fp = @stream_socket_client($remote, $errno, $errstr, 10);
    if (!$fp) throw new RuntimeException("SMTP : connexion impossible ($errstr)");
    stream_set_timeout($fp, 10);
    try {
        smtp_expect($fp, [220]);
        fwrite($fp, "EHLO gomission.local\r\n"); smtp_expect($fp, [250]);
        if ($secure === 'tls') {
            fwrite($fp, "STARTTLS\r\n"); smtp_expect($fp, [220]);
            if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) throw new RuntimeException('SMTP : STARTTLS refusé');
            fwrite($fp, "EHLO gomission.local\r\n"); smtp_expect($fp, [250]);
        }
        $user = (string)cfg('smtp_user');
        if ($user !== '') {
            fwrite($fp, "AUTH LOGIN\r\n"); smtp_expect($fp, [334]);
            fwrite($fp, base64_encode($user) . "\r\n"); smtp_expect($fp, [334]);
            fwrite($fp, base64_encode((string)cfg('smtp_pass')) . "\r\n"); smtp_expect($fp, [235]);
        }
        $from = (string)(cfg('mail_from') ?: $user ?: 'no-reply@gomission.local');
        fwrite($fp, "MAIL FROM:<$from>\r\n"); smtp_expect($fp, [250]);
        fwrite($fp, "RCPT TO:<$to>\r\n"); smtp_expect($fp, [250, 251]);
        fwrite($fp, "DATA\r\n"); smtp_expect($fp, [354]);
        $msg = build_mime($to, $subject, $body);
        $msg = preg_replace('/^\./m', '..', $msg);
        fwrite($fp, $msg . "\r\n.\r\n"); smtp_expect($fp, [250]);
        fwrite($fp, "QUIT\r\n");
    } finally {
        fclose($fp);
    }
}

function send_mail(string $to, string $subject, string $body): string
{
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) return 'error';
    try {
        if ((string)cfg('smtp_host') !== '') { smtp_send($to, $subject, $body); return 'smtp'; }
        $dir = mail_outbox_dir();
        if (!is_dir($dir) && !@mkdir($dir, 0750, true)) return 'error';
        $file = $dir . '/' . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.eml';
        return file_put_contents($file, build_mime($to, $subject, $body)) === false ? 'error' : 'outbox';
    } catch (Throwable $e) {
        error_log('GoMission mailer: ' . $e->getMessage());
        return 'error';
    }
}

/** URL absolue d'une page HTML de l'application (base_url configurable, sinon déduite de la requête). */
function app_url(string $page): string
{
    $base = (string)cfg('base_url');
    if ($base === '') {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        if (!preg_match('/^[A-Za-z0-9.\-]+(:\d+)?$/', $host)) $host = 'localhost';
        $dir = preg_replace('#/App/PHP(/api)?/[^/]*$#', '', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
        $base = $scheme . '://' . $host . $dir;
    }
    return rtrim($base, '/') . '/App/HTML/' . ltrim($page, '/');
}
