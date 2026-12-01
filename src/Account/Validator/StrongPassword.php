<?php

namespace App\Account\Validator;

use Symfony\Component\Validator\Constraint;

#[\Attribute(\Attribute::TARGET_PROPERTY | \Attribute::TARGET_METHOD | \Attribute::TARGET_PARAMETER)]
final class StrongPassword extends Constraint
{
    /** @param string[] $personalData */
    public function __construct(public array $personalData = [], ?array $groups = null, mixed $payload = null)
    {
        parent::__construct([], $groups, $payload);
    }
}
