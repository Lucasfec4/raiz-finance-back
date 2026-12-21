<?php

namespace App\Services\Contracts;

interface MailServiceInterface
{
    public function sendHtml(string $toEmail, string $toName, string $subject, string $htmlBody): bool;
}
