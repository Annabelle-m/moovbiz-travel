<?php

namespace App\Account\Service;

use App\Account\Entity\User;
use App\Shared\Constant\Routes;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Environment;

/** Sends the invitation e-mail with the "define your password" link. */
final class InvitationMailer
{
    private const SUBJECT = 'Invitation à rejoindre MoovBiz Travel';
    private const TEMPLATE = 'emails/user_created.html.twig';

    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly Environment $twig,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly string $mailerFrom,
    ) {
    }

    public function send(User $user, string $resetToken): void
    {
        $resetUrl = $this->urlGenerator->generate(
            Routes::APP_RESET_PASSWORD,
            ['token' => $resetToken],
            UrlGeneratorInterface::ABSOLUTE_URL
        );

        $this->mailer->send(
            (new Email())
                ->from($this->mailerFrom)
                ->to($user->getEmail())
                ->subject(self::SUBJECT)
                ->html($this->twig->render(self::TEMPLATE, ['user' => $user, 'resetUrl' => $resetUrl]))
        );
    }
}
