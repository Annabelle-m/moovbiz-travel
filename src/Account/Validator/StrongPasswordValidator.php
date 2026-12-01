<?php

namespace App\Account\Validator;

use App\Account\Service\PasswordPolicy;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

final class StrongPasswordValidator extends ConstraintValidator
{
    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof StrongPassword) {
            throw new UnexpectedTypeException($constraint, StrongPassword::class);
        }
        if ($value === null || $value === '') {
            return;
        }

        foreach (PasswordPolicy::violations((string) $value, $constraint->personalData) as $message) {
            $this->context->buildViolation($message)->addViolation();
        }
    }
}
