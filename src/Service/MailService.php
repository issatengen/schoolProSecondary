<?php

namespace App\Service;

use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

class MailService
{
    public function __construct(MailerInterface $mailer)
    {
        $this->mailer = $mailer;
    }

    public function sendEmail(string $sender, string $senderName, string $to, string $subject, string $htmlBody): bool
    {
        try {
            $email = (new Email())
                ->from(new Address($sender, $senderName))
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