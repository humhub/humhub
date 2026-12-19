<?php

declare(strict_types=1);

namespace tests\codeception\unit;

use humhub\modules\user\models\Password;
use tests\codeception\_support\HumHubDbTestCase;

class AdditionalPasswordValidationTest extends HumHubDbTestCase
{
    protected $password;

    public function setUp(): void
    {
        $this->password = new Password();
        parent::setUp();
    }

    public function testValidateNewPasswordNeedsToBeAtLeast8CharactersLong(): void
    {
        $this->password->newPassword = 'qWErty';
        $this->assertFalse($this->password->validate(['newPassword']));

        $this->password->newPassword = 'qWErtyqwerty';
        $this->assertTrue($this->password->validate(['newPassword']));
    }

    public function testValidateNewPasswordHasToContainTwoUppercaseLetter(): void
    {
        $this->password->newPassword = 'qwertyqwerty';
        $this->assertFalse($this->password->validate(['newPassword']));

        $this->password->newPassword = 'qWErtyqwerty';
        $this->assertTrue($this->password->validate(['newPassword']));
    }

    public function testValidateNewPasswordConfirmNeedsToBeAtLeast8CharactersLong(): void
    {
        $this->password->newPasswordConfirm = 'qWErty';
        $this->assertFalse($this->password->validate(['newPasswordConfirm']));

        $this->password->newPasswordConfirm = 'qWErtyqwerty';
        $this->assertTrue($this->password->validate(['newPasswordConfirm']));
    }

    public function testValidateNewPasswordConfirmHasToContainTwoUppercaseLetter(): void
    {
        $this->password->newPasswordConfirm = 'qwertyqwerty';
        $this->assertFalse($this->password->validate(['newPasswordConfirm']));

        $this->password->newPasswordConfirm = 'qWErtyqwerty';
        $this->assertTrue($this->password->validate(['newPasswordConfirm']));
    }
}
