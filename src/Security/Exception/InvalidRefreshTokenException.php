<?php

namespace App\Security\Exception;

/** Levée quand un refresh token est inconnu, expiré, révoqué ou rejoué. Le motif n'est jamais renvoyé au client. */
final class InvalidRefreshTokenException extends \RuntimeException
{
    public function __construct(public readonly string $reason)
    {
        parent::__construct('Refresh token invalide : ' . $reason);
    }
}
