<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace tests\codeception\unit\models;

use humhub\modules\user\models\User;
use tests\codeception\_support\HumHubDbTestCase;

/**
 * A deleted user is renamed to `deleted-<id>`, so a new or changed username must not start with `deleted-`
 */
class ReservedUsernameTest extends HumHubDbTestCase
{
    public function testUsernamesOfDeletedUsersAreReserved(): void
    {
        $user = new User(['email' => 'new@example.com']);
        foreach (['deleted-anna', 'Deleted-Anna', 'DELETED-42'] as $username) {
            $user->username = $username;
            $this->assertFalse($user->validate('username'), $username);
            $this->assertSame(['Usernames starting with "deleted-" are reserved.'], $user->getErrors('username'));
        }
        foreach (['deleted_anna', 'deletedanna', 'deleted', 'anna-deleted-42'] as $username) {
            $user->username = $username;
            $this->assertTrue($user->validate('username'), $username);
        }

        // renaming a user
        $user = User::findOne(['id' => 2]);
        $user->username = 'deleted-42';
        $this->assertFalse($user->validate('username'));
    }

    public function testAUserWithAReservedUsernameKeepsIt(): void
    {
        // e.g. a deleted user, or a user named so before the prefix was reserved
        User::findOne(['id' => 2])->updateAttributes(['username' => 'deleted-anna']);

        $user = User::findOne(['id' => 2]);
        $user->scenario = User::SCENARIO_EDIT_ADMIN;
        $user->language = 'de';
        $this->assertTrue($user->save(), implode(' ', $user->getErrorSummary(true)));
        $this->assertSame('deleted-anna', User::findOne(['id' => 2])->username);
    }
}
