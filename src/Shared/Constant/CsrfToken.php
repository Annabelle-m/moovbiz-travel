<?php

namespace App\Shared\Constant;

/** CSRF token identifiers. The Twig templates must use the same ids (see components/_csrf). */
final class CsrfToken
{
    public const DELETE_PREFIX = 'delete';
    public const DELETE_ACCOUNT = 'delete_account';
    public const FORM_FIELD = '_token';

    private function __construct()
    {
    }

    /** Token id for deleting one entity, e.g. "delete42". */
    public static function deleteEntity(int|string|null $id): string
    {
        return self::DELETE_PREFIX . $id;
    }
}
