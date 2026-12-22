<?php
declare(strict_types=1);

class Mailer
{
    public static function send(string $toEmail, string $subject, string $htmlBody, ?string $replyTo = null): bool
    {
        if (!Validator::isValidEmail($toEmail)) {
            return false;
        }

        $smtpEnabled = Settings::get('smtp_enabled', '0') === '1';
        $fromEmail = Settings::get('smtp_sender_email', Settings::get('contact_email', 'contact@brotherselevator.com'));
        $fromName = Settings::get('smtp_sender_name', 'Brothers Elevator');

        if ($smtpEnabled && Settings::get('smtp_host') !== '') {
            return self::sendViaSmtp(
                Settings::get('smtp_host'),
                (int) Settings::get('smtp_port', '587'),
                Settings::get('smtp_username'),
                Settings::get('smtp_password'),
                strtolower(Settings::get('smtp_encryption', 'tls')),
                $fromEmail,
                $fromName,
                $toEmail,
                $subject,
                $htmlBody,
                $replyTo
            );
        }

        // Fallback to PHP mail() if configured on server (never crash on local dev)
        $headers = [
            'MIME-Version: 1.0',
            'Content-type: text/html; charset=UTF-8',
            'From: ' . self::encodeHeader($fromName) . ' <' . $fromEmail . '>',
        ];
        if ($replyTo && Validator::isValidEmail($replyTo)) {
            $headers[] = 'Reply-To: ' . $replyTo;
        }

        try {
            $sent = @mail($toEmail, self::encodeHeader($subject), $htmlBody, implode("\r\n", $headers));
            if (!$sent) {
                self::logError('PHP mail() returned false (SMTP not configured on local server or mail transport unavailable).');
            }
            return $sent;
        } catch (Throwable $e) {
            self::logError('PHP mail() failed: ' . $e->getMessage());
            return false;
        }
    }

    public static function sendTemplate(string $templateKey, string $toEmail, array $vars, ?string $replyTo = null): bool
    {
        $tpl = Database::fetch('SELECT subject, body_html FROM email_templates WHERE template_key = ? LIMIT 1', [$templateKey]);
        if (!$tpl) {
            return false;
        }

        $subject = $tpl['subject'];
        $body = $tpl['body_html'];
        foreach ($vars as $k => $v) {
            $safeVal = Helpers::e((string) $v);
            $subject = str_replace('{{' . $k . '}}', (string) $v, $subject);
            $body = str_replace('{{' . $k . '}}', nl2br($safeVal), $body);
        }

        return self::send($toEmail, $subject, $body, $replyTo);
    }

    private static function sendViaSmtp(
        string $host,
        int $port,
        string $username,
        string $password,
        string $encryption,
        string $fromEmail,
        string $fromName,
        string $toEmail,
        string $subject,
        string $htmlBody,
        ?string $replyTo
    ): bool {
        $transportHost = ($encryption === 'ssl' ? 'ssl://' : '') . $host;
        $errno = 0;
        $errstr = '';

        $socket = @stream_socket_client($transportHost . ':' . $port, $errno, $errstr, 12);
        if (!$socket) {
            self::logError("SMTP connection error ({$host}:{$port}): {$errstr}");
            return false;
        }

        stream_set_timeout($socket, 12);

        try {
            self::expectCode($socket, 220);
            $ehloHost = $_SERVER['HTTP_HOST'] ?? 'brotherselevator.com';
            self::writeLine($socket, 'EHLO ' . preg_replace('/[^a-zA-Z0-9.-]/', '', $ehloHost));
            self::expectCode($socket, 250);

            if ($encryption === 'tls') {
                self::writeLine($socket, 'STARTTLS');
                self::expectCode($socket, 220);
                if (!@stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new RuntimeException('Unable to negotiate STARTTLS encryption.');
                }
                self::writeLine($socket, 'EHLO ' . preg_replace('/[^a-zA-Z0-9.-]/', '', $ehloHost));
                self::expectCode($socket, 250);
            }

            if ($username !== '') {
                self::writeLine($socket, 'AUTH LOGIN');
                self::expectCode($socket, 334);
                self::writeLine($socket, base64_encode($username));
                self::expectCode($socket, 334);
                self::writeLine($socket, base64_encode($password));
                self::expectCode($socket, 235);
            }

            self::writeLine($socket, 'MAIL FROM:<' . $fromEmail . '>');
            self::expectCode($socket, 250);
            self::writeLine($socket, 'RCPT TO:<' . $toEmail . '>');
            self::expectCode($socket, 250);
            self::writeLine($socket, 'DATA');
            self::expectCode($socket, 354);

            $headers = [
                'Date: ' . date('r'),
                'From: ' . self::encodeHeader($fromName) . ' <' . $fromEmail . '>',
                'To: <' . $toEmail . '>',
                'Subject: ' . self::encodeHeader($subject),
                'MIME-Version: 1.0',
                'Content-Type: text/html; charset=UTF-8',
                'Content-Transfer-Encoding: base64',
            ];
            if ($replyTo && Validator::isValidEmail($replyTo)) {
                $headers[] = 'Reply-To: <' . $replyTo . '>';
            }

            $message = implode("\r\n", $headers) . "\r\n\r\n" . chunk_split(base64_encode($htmlBody)) . "\r\n.";
            self::writeLine($socket, $message);
            self::expectCode($socket, 250);
            self::writeLine($socket, 'QUIT');
            fclose($socket);
            return true;
        } catch (Throwable $e) {
            self::logError('SMTP send failed: ' . $e->getMessage());
            @fclose($socket);
            return false;
        }
    }

    private static function writeLine($socket, string $cmd): void
    {
        fwrite($socket, $cmd . "\r\n");
    }

    private static function expectCode($socket, int $expectedCode): void
    {
        $response = '';
        while (($line = fgets($socket, 515)) !== false) {
            $response .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }
        $code = (int) substr($response, 0, 3);
        if ($code !== $expectedCode) {
            throw new RuntimeException("Unexpected SMTP response (expected {$expectedCode}): {$response}");
        }
    }

    private static function encodeHeader(string $text): string
    {
        return '=?UTF-8?B?' . base64_encode($text) . '?=';
    }

    private static function logError(string $message): void
    {
        @file_put_contents(LOG_PATH . '/mail_errors.log', '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL, FILE_APPEND);
    }
}
