<?php
/**
 * Optional Email Verification Mailer (Resend API or Standard SMTP)
 */

declare(strict_types=1);

function isEmailVerificationEnabled(): bool
{
    return RESEND_API_KEY !== '' || (SMTP_HOST !== '' && SMTP_USER !== '' && SMTP_PASS !== '');
}

function buildAppBaseUrl(): string
{
    if (APP_URL !== '') {
        return APP_URL;
    }
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $scheme = $isHttps ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $scheme . '://' . $host;
}

function sendVerificationEmail(string $toEmail, string $fullName, string $token): bool
{
    if (!isEmailVerificationEnabled()) {
        return false;
    }

    $verifyUrl = buildAppBaseUrl() . '/verify_email.php?token=' . urlencode($token);
    $subject = '[' . APP_NAME . '] Verifikasi Alamat Email Anda';
    $safeName = htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8');
    $safeUrl = htmlspecialchars($verifyUrl, ENT_QUOTES, 'UTF-8');

    $htmlBody = "<p>Halo <strong>{$safeName}</strong>,</p>"
        . "<p>Terima kasih telah mendaftar di <strong>" . htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8') . "</strong>.</p>"
        . "<p>Silakan klik tautan berikut untuk memverifikasi bahwa email Anda aktif:</p>"
        . "<p><a href=\"{$safeUrl}\">{$safeUrl}</a></p>"
        . "<p>Jika Anda tidak merasa mendaftar, abaikan email ini.</p>";

    if (RESEND_API_KEY !== '') {
        $payload = json_encode([
            'from' => MAIL_FROM_NAME . ' <' . MAIL_FROM_EMAIL . '>',
            'to' => [$toEmail],
            'subject' => $subject,
            'html' => $htmlBody,
        ]);
        $ctx = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Authorization: Bearer " . RESEND_API_KEY . "\r\nContent-Type: application/json\r\n",
                'content' => $payload,
                'timeout' => 10,
                'ignore_errors' => true,
            ],
        ]);
        $res = @file_get_contents('https://api.resend.com/emails', false, $ctx);
        if ($res === false) {
            return false;
        }
        $decoded = json_decode($res, true);
        return is_array($decoded) && !empty($decoded['id']);
    }

    return sendViaSmtp($toEmail, $subject, $htmlBody);
}

function sendViaSmtp(string $toEmail, string $subject, string $htmlBody): bool
{
    $host = SMTP_HOST;
    $port = SMTP_PORT;
    $remote = ($port === 465 ? 'ssl://' : 'tcp://') . $host . ':' . $port;

    $fp = @stream_socket_client($remote, $errno, $errstr, 10);
    if (!$fp) {
        return false;
    }

    $read = static function () use ($fp): string {
        $data = '';
        while ($line = fgets($fp, 515)) {
            $data .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }
        return $data;
    };

    $cmd = static function (string $command, string $expectCode) use ($fp, $read): bool {
        fwrite($fp, $command . "\r\n");
        $resp = $read();
        return str_starts_with($resp, $expectCode);
    };

    $greet = $read();
    if (!str_starts_with($greet, '220')) {
        fclose($fp);
        return false;
    }

    $serverName = $_SERVER['SERVER_NAME'] ?? 'localhost';
    if (!$cmd('EHLO ' . $serverName, '250')) {
        fclose($fp);
        return false;
    }

    if ($port !== 465) {
        if (!$cmd('STARTTLS', '220')) {
            fclose($fp);
            return false;
        }
        if (!@stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            fclose($fp);
            return false;
        }
        if (!$cmd('EHLO ' . $serverName, '250')) {
            fclose($fp);
            return false;
        }
    }

    if (!$cmd('AUTH LOGIN', '334')
        || !$cmd(base64_encode(SMTP_USER), '334')
        || !$cmd(base64_encode(SMTP_PASS), '235')
        || !$cmd('MAIL FROM:<' . MAIL_FROM_EMAIL . '>', '250')
        || !$cmd('RCPT TO:<' . $toEmail . '>', '250')
        || !$cmd('DATA', '354')
    ) {
        fclose($fp);
        return false;
    }

    $headers = [
        'From: ' . MAIL_FROM_NAME . ' <' . MAIL_FROM_EMAIL . '>',
        'To: <' . $toEmail . '>',
        'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=',
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8',
        'Content-Transfer-Encoding: base64',
    ];
    $message = implode("\r\n", $headers) . "\r\n\r\n" . chunk_split(base64_encode($htmlBody)) . "\r\n.";

    $ok = $cmd($message, '250');
    $cmd('QUIT', '221');
    fclose($fp);
    return $ok;
}
