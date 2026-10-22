<?php
namespace Core;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class Mailer {
    public static function send(string $toEmail, string $subject, string $templateName, array $placeholders = []): bool {
        $config = require __DIR__ . '/../config/mail.php';
        $appConfig = require __DIR__ . '/../config/app.php';

        $templatePath = __DIR__ . "/../email_templates/{$templateName}.html";
        $body = '';
        if (file_exists($templatePath)) {
            $body = file_get_contents($templatePath);
            foreach ($placeholders as $key => $val) {
                $body = str_replace("{" . $key . "}", htmlspecialchars((string)$val), $body);
            }
        } else {
            $body = "<p>Notification from BGL Capital: " . json_encode($placeholders) . "</p>";
        }

        // Always log outgoing email to local log for development and audit
        self::logEmail($toEmail, $subject, $placeholders, $body);

        // If in development and SMTP password is placeholder, do not block execution on SMTP errors
        if (($appConfig['env'] ?? 'development') === 'development' && ($config['password'] ?? '') === 'YourStrongSmtpPassword') {
            return true;
        }

        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = $config['host'];
            $mail->SMTPAuth   = true;
            $mail->Username   = $config['username'];
            $mail->Password   = $config['password'];
            $mail->SMTPSecure = ($config['encryption'] === 'ssl') ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = $config['port'];
            $mail->Timeout    = 5;

            $mail->setFrom($config['from_email'], $config['from_name']);
            $mail->addAddress($toEmail);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $body;

            return $mail->send();
        } catch (Exception $e) {
            error_log("Mailer Error ({$toEmail}): " . $e->getMessage());
            return false;
        }
    }

    private static function logEmail(string $to, string $subject, array $data, string $body): void {
        $logDir = __DIR__ . '/../storage/logs';
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
        $logFile = $logDir . '/mail.log';
        $entry = sprintf(
            "[%s] TO: %s | SUBJECT: %s | DATA: %s\n",
            date('Y-m-d H:i:s'),
            $to,
            $subject,
            json_encode($data)
        );
        file_put_contents($logFile, $entry, FILE_APPEND);
    }
}
