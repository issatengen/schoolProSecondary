<?php

namespace App\Service;

use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

class MailService
{
    private MailerInterface $mailer;
    private string $fromEmail;
    private string $fromName;

    public function __construct(MailerInterface $mailer)
    {
        $this->mailer = $mailer;
        $this->fromEmail = trim((string) ($_ENV['MAILER_FROM_EMAIL'] ?? getenv('MAILER_FROM_EMAIL') ?? 'issatengen12@gmail.com'));
        $this->fromName = trim((string) ($_ENV['MAILER_FROM_NAME'] ?? getenv('MAILER_FROM_NAME') ?? 'LogixSP'));
    }

    public function sendEmail(string $to, string $subject, string $htmlBody): bool
    {
        try {
            $email = (new Email())
                ->from(new Address($this->fromEmail, $this->fromName))
                ->to($to)
                ->subject($subject)
                ->html($htmlBody);

            $this->mailer->send($email);
            return true;
        } catch (\Exception $e) {
            throw new \Exception('Erreur d\'envoi : ' . $e->getMessage());
        }
    }
}