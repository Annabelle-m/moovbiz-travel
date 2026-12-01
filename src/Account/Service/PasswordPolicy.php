<?php

namespace App\Account\Service;

/**
 * Password rules aligned with CNIL guidance (12+ characters mixing 4 character types).
 * Pure PHP, no dependency: usable from controllers, forms and tests.
 */
final class PasswordPolicy
{
    public const MIN_LENGTH = 12;
    public const MAX_LENGTH = 4096;

    /**
     * @param string[] $personalData values the password must not contain (first name, last name, e-mail local part...)
     *
     * @return string[] human readable violations, empty when the password is valid
     */
    public static function violations(string $password, array $personalData = []): array
    {
        $errors = [];

        if (mb_strlen($password) < self::MIN_LENGTH) {
            $errors[] = sprintf('Le mot de passe doit contenir au moins %d caractères.', self::MIN_LENGTH);
        }
        if (mb_strlen($password) > self::MAX_LENGTH) {
            $errors[] = 'Le mot de passe est trop long.';
        }
        if (!preg_match('/\p{Ll}/u', $password)) {
            $errors[] = 'Ajoutez au moins une minuscule.';
        }
        if (!preg_match('/\p{Lu}/u', $password)) {
            $errors[] = 'Ajoutez au moins une majuscule.';
        }
        if (!preg_match('/\d/', $password)) {
            $errors[] = 'Ajoutez au moins un chiffre.';
        }
        if (!preg_match('/[^\p{L}\d]/u', $password)) {
            $errors[] = 'Ajoutez au moins un caractère spécial.';
        }

        $lower = mb_strtolower($password);
        foreach ($personalData as $value) {
            $value = mb_strtolower(trim((string) $value));
            if (mb_strlen($value) >= 3 && str_contains($lower, $value)) {
                $errors[] = 'Le mot de passe ne doit pas contenir votre nom, prénom ou e-mail.';
                break;
            }
        }

        return $errors;
    }

    public static function isValid(string $password, array $personalData = []): bool
    {
        return self::violations($password, $personalData) === [];
    }
}
