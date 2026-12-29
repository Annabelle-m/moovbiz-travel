<?php

namespace App\Shared\Constant;

/** CSRF token identifiers. The Twig templates must use the same ids (see components/_csrf). */
final class CsrfToken
{
    public const DELETE_PREFIX = 'delete';
    public const DELETE_ACCOUNT = 'delete_account';
    public const FORM_FIELD = '_token';
    public const CONTACT = 'contact';
    public const FORGOT_PASSWORD = 'forgot_password';
    public const DECISION_PREFIX = 'decision';

    public const PAYMENT_PREFIX = 'payment';

    private function __construct()
    {
    }

    /** Token id for approving or rejecting one booking. */
    public static function decision(int|string|null $id): string
    {
        return self::DECISION_PREFIX . $id;
    }

    /** Token id for paying one booking. */
    public static function payment(int|string|null $id): string
    {
        return self::PAYMENT_PREFIX . $id;
    }

    /** Token id for deleting one entity, e.g. "delete42". */
    public static function deleteEntity(int|string|null $id): string
    {
        return self::DELETE_PREFIX . $id;
    }
}
