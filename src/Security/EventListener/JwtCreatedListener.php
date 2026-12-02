<?php

namespace App\Security\EventListener;

use App\Account\Entity\User;
use Lexik\Bundle\JWTAuthenticationBundle\Event\JWTCreatedEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

/** Ajoute l'id utilisateur et l'id société au JWT (utile aux futurs microservices Java). Aucune donnée personnelle sensible. */
final class JwtCreatedListener
{
    #[AsEventListener(event: 'lexik_jwt_authentication.on_jwt_created')]
    public function __invoke(JWTCreatedEvent $event): void
    {
        $user = $event->getUser();
        if (!$user instanceof User) {
            return;
        }

        $payload = $event->getData();
        $payload['uid'] = $user->getId();
        $company = $user->getCompany();
        if ($company && method_exists($company, 'getId')) {
            $payload['cid'] = $company->getId();
        }
        $event->setData($payload);
    }
}
