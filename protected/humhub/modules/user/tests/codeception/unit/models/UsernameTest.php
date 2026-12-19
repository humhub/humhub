<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2019 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace tests\codeception\unit\models;

use tests\codeception\_support\HumHubDbTestCase;
use humhub\modules\user\models\User;
use Yii;

class UsernameTest extends HumHubDbTestCase
{
    public function testUserNameValidation(): void
    {
        $user = User::findOne(['id' => 1]);
        $user->username = 'valid';
        $this->assertTrue($user->validate('username'));
        $user->username = "test\x00Char";
        $this->assertFalse($user->validate('username'));
        $user->username = 'test/slash';
        $this->assertFalse($user->validate('username'));
        $user->username = '123890AßäöüÄÖÜĆ_-@#$%^&*()[]{}+=<>:;,.?!|~"\'\\';
        $this->assertFalse($user->validate('username'));
        $user->username = 'user@example.com';
        $this->assertTrue($user->validate('username'));
        $user->username = 'user-name';
        $this->assertTrue($user->validate('username'));
        $user->username = 'user_name';
        $this->assertTrue($user->validate('username'));
        $user->username = 'user.name';
        $this->assertTrue($user->validate('username'));
    }

    public function testUsernameLength(): void
    {
        $userModule = Yii::$app->getModule('user');
        $user = User::findOne(['id' => 1]);

        // By default the rule stays at 50, below what the column holds
        $user->username = str_repeat('a', 50);
        $this->assertTrue($user->validate('username'));
        $user->username = str_repeat('a', 51);
        $this->assertFalse($user->validate('username'));

        // Raised to the column size, a username of that length is stored in full
        $maximumUsernameLength = $userModule->maximumUsernameLength;
        $userModule->maximumUsernameLength = 100;
        try {
            $user = User::findOne(['id' => 1]);
            $user->username = str_repeat('b', 100);
            $this->assertTrue($user->save());
            $this->assertSame(str_repeat('b', 100), User::find()->select('username')->where(['id' => 1])->scalar());
        } finally {
            $userModule->maximumUsernameLength = $maximumUsernameLength;
        }
    }
}
