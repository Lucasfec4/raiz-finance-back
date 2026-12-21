<?php

namespace App\Services;

use App\Services\Contracts\MailServiceInterface;
use PHPMailer\PHPMailer\PHPMailer;

class PhpMailerService implements MailServiceInterface
{
    public function sendHtml(string $toEmail, string $toName, string $subject, string $htmlBody): bool
    {
        if (app()->environment('testing')) {
            return true;
        }

        $mailer = new PHPMailer(true);
        $mailer->isSMTP();
        $mailer->Host = (string) config('mail.mailers.smtp.host', env('MAIL_HOST', '127.0.0.1'));
        $mailer->Port = (int) config('mail.mailers.smtp.port', env('MAIL_PORT', 2525));

        $username = config('mail.mailers.smtp.username', env('MAIL_USERNAME'));
        $password = config('mail.mailers.smtp.password', env('MAIL_PASSWORD'));

        if (! empty($username)) {
            $mailer->SMTPAuth = true;
            $mailer->Username = (string) $username;
            $mailer->Password = (string) $password;
        }

        $scheme = config('mail.mailers.smtp.scheme', env('MAIL_SCHEME'));
        if ($scheme === 'smtps' || $scheme === 'ssl') {
            $mailer->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        } elseif ($scheme === 'tls') {
            $mailer->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        }

        $mailer->CharSet = PHPMailer::CHARSET_UTF8;
        $mailer->setFrom(
            (string) config('mail.from.address', env('MAIL_FROM_ADDRESS', 'noreply@raizfinance.local')),
            (string) config('mail.from.name', env('MAIL_FROM_NAME', 'RaizFinance')),
        );
        $mailer->addAddress($toEmail, $toName);
        $mailer->isHTML(true);
        $mailer->Subject = $subject;
        $mailer->Body = $htmlBody;

        return $mailer->send();
    }
}
