<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Sends HTML mail. MAIL_DRIVER=log (default) writes to storage/logs/mail.log for development;
 * MAIL_DRIVER=smtp uses an implicit-TLS SMTP connection (port 465) with AUTH LOGIN.
 */
final class Mailer
{
    public static function sendTemplate(string $to, string $subject, string $template, array $vars = []): void
    {
        $file = API_ROOT . '/templates/' . $template;
        $html = is_file($file) ? (string) file_get_contents($file) : '';
        foreach ($vars as $k => $v) {
            $html = str_replace('{' . $k . '}', htmlspecialchars((string) $v, ENT_QUOTES), $html);
        }
        self::send($to, $subject, $html);
    }

    public static function send(string $to, string $subject, string $html): void
    {
        if (Env::get('MAIL_DRIVER', 'log') !== 'smtp') {
            Logger::write('mail.log', sprintf("[%s] to=%s subject=%s\n%s\n\n", date('c'), $to, $subject, strip_tags($html)));
            return;
        }

        $host = Env::get('SMTP_HOST', '');
        $port = Env::int('SMTP_PORT', 465);
        $user = Env::get('SMTP_USER', '');
        $pass = Env::get('SMTP_PASS', '');
        $fromName = Env::get('MAIL_FROM_NAME', 'BGL CAPITAL');
        $from = Env::get('MAIL_FROM', $user);

        $fp = stream_socket_client("ssl://$host:$port", $errno, $errstr, 30);
        if (!$fp) {
            throw new \RuntimeException("SMTP connect failed: $errstr");
        }
        stream_set_timeout($fp, 30);

        $expect = static function ($fp, string $code): void {
            $line = '';
            do {
                $line = fgets($fp, 515);
                if ($line === false) {
                    throw new \RuntimeException('SMTP connection lost');
                }
            } while (isset($line[3]) && $line[3] === '-');
            if (!str_starts_with($line, $code)) {
                throw new \RuntimeException('SMTP error: ' . trim($line));
            }
        };
        $cmd = static function ($fp, string $c, string $code) use ($expect): void {
            fwrite($fp, $c . "\r\n");
            $expect($fp, $code);
        };

        $expect($fp, '220');
        $cmd($fp, 'EHLO portal', '250');
        $cmd($fp, 'AUTH LOGIN', '334');
        $cmd($fp, base64_encode($user), '334');
        $cmd($fp, base64_encode($pass), '235');
        $cmd($fp, "MAIL FROM:<$from>", '250');
        $cmd($fp, "RCPT TO:<$to>", '250');
        $cmd($fp, 'DATA', '354');

        $headers = [
            'From: =?UTF-8?B?' . base64_encode($fromName) . "?= <$from>",
            "To: <$to>",
            'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=',
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
            'Date: ' . date('r'),
        ];
        $body = chunk_split(base64_encode($html));
        fwrite($fp, implode("\r\n", $headers) . "\r\n\r\n" . $body . "\r\n.\r\n");
        $expect($fp, '250');
        $cmd($fp, 'QUIT', '221');
        fclose($fp);
    }
}
