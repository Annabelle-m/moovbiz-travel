<?php

namespace App\Tests\Unit;

use App\Account\Service\PasswordPolicy;
use PHPUnit\Framework\TestCase;

final class PasswordPolicyTest extends TestCase
{
    public function testAcceptsStrongPassword(): void
    {
        $this->assertTrue(PasswordPolicy::isValid('Voyage#Pro2026!x'));
    }

    public function testRejectsShortPassword(): void
    {
        $this->assertFalse(PasswordPolicy::isValid('Ab1#'));
    }

    public function testRequiresFourCharacterTypes(): void
    {
        $this->assertFalse(PasswordPolicy::isValid('alllowercaseonly'));
        $this->assertFalse(PasswordPolicy::isValid('NoDigitsOrSpecial'));
        $this->assertFalse(PasswordPolicy::isValid('NoSpecial123456'));
    }

    public function testRejectsPersonalData(): void
    {
        $this->assertFalse(PasswordPolicy::isValid('Camille#Martin2026', ['Camille']));
    }
}
