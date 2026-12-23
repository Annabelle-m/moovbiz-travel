<?php

namespace App\Home\Service;

use Psr\Log\LoggerInterface;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

/** Forwards the home page contact form to the MoovBiz team. */
final class ContactMailer
{
    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly LoggerInterface $logger,
        private readonly string $mailerFrom,
        private readonly string $contactEmail,
    ) {
    }

    /** @param array<string, string> $data */
    public function send(array $data): bool
    {
        $body = sprintf(
            "Nom : %s %s\nE-mail : %s\nTéléphone : %s\n\n%s",
            $data['prenom'] ?? '',
            $data['nom'],
            $data['email'],
            $data['telephone'] ?? '',
            $data['message']
        );

        try {
            $this->mailer->send(
                (new Email())
                    ->from($this->mailerFrom)
                    ->to($this->contactEmail)
                    ->replyTo($data['email'])
                    ->subject('Nouveau message depuis le site')
                    ->text($body)
            );
        } catch (TransportExceptionInterface $e) {
            $this->logger->error('Contact e-mail not sent', ['exception' => $e]);

            return false;
        }

        return true;
    }
}
