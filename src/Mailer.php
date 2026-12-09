<?php

declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;

/**
 * Sends the framed photo to the guest.
 * MAIL_DRIVER=log (default) writes the message to storage/mail so the app runs without an SMTP server.
 * MAIL_DRIVER=smtp sends it through PHPMailer with the SMTP_* settings.
 */
final class Mailer
{
    public function __construct(private array $config)
    {
    }

    public function sendPhoto(string $toEmail, string $toName, string $photoPath, string $html): void
    {
        if ($this->config['mail_driver'] === 'smtp') {
            $this->viaSmtp($toEmail, $toName, $photoPath, $html);
            return;
        }

        $dir = $this->config['storage'] . '/mail';
        @mkdir($dir, 0775, true);
        file_put_contents(
            $dir . '/' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.html',
            "<!-- To: {$toName} <{$toEmail}> | Attachment: " . basename($photoPath) . " -->\n" . $html
        );
    }

    private function viaSmtp(string $toEmail, string $toName, string $photoPath, string $html): void
    {
        if (!class_exists(PHPMailer::class)) {
            throw new RuntimeException('Run composer install to send email over SMTP.');
        }

        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = $this->config['smtp_host'];
        $mail->Port = $this->config['smtp_port'];
        $mail->SMTPAuth = true;
        $mail->Username = $this->config['smtp_user'];
        $mail->Password = $this->config['smtp_pass'];
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->CharSet = 'UTF-8';
        $mail->setFrom($this->config['mail_from'], $this->config['event_name']);
        $mail->addAddress($toEmail, $toName);
        $mail->Subject = t('mail.subject', ['event' => $this->config['event_name']]);
        $mail->isHTML(true);
        $mail->Body = $html;
        $mail->addAttachment($photoPath, 'foto.png');
        $mail->send();
    }
}
