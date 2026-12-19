<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\tests\codeception\api;

use ApiTester;
use humhub\modules\user\models\User;
use PHPUnit\Framework\Assert;
use Yii;

/**
 * The caller's own account data
 * (`humhub\modules\user\controllers\api\AccountController`).
 */
class AccountApiCest
{
    public function testCurrentAccount(ApiTester $I): void
    {
        $I->wantTo('read my own account');
        $I->amLoggedInAs(1);

        $I->sendGet('account');
        $I->seeResponseCodeIs(200);
        $I->seeResponseContainsJson(['id' => 1, 'displayName' => 'Admin Tester', 'contentContainerId' => 1]);
        // The user shape carries neither localized text nor presence — both are client
        // concerns and would make an otherwise cacheable payload per-caller and per-language
        // (see `user\serializers\UserSerializer`).
        foreach (['imageAlt', 'online'] as $absent) {
            Assert::assertSame([], $I->grabDataFromResponseByJsonPath('$.' . $absent));
        }
    }

    public function testBlockedUsers(ApiTester $I): void
    {
        $I->wantTo('read the ids of the users I blocked');

        // The blocked user's own `blockForUser()` writes into the BLOCKING user's list
        $admin = User::findOne(['id' => 1]);
        $user1 = User::findOne(['id' => 2]);
        Assert::assertTrue($user1->blockForUser($admin));

        try {
            $I->amLoggedInAs(1);
            $I->sendGet('account/blocked-users');
            $I->seeResponseCodeIs(200);
            $I->seeResponseContainsJson(['results' => [2]]);
        } finally {
            $user1->unblockForUser($admin);
        }
    }

    public function testBlockedUsersIsEmptyWithoutBlocks(ApiTester $I): void
    {
        $I->wantTo('see an empty list when I blocked nobody');
        $I->amLoggedInAs(2);

        $I->sendGet('account/blocked-users');
        $I->seeResponseCodeIs(200);
        $I->seeResponseEquals(json_encode(['results' => []]));
    }

    public function testGuestsAreRejected(ApiTester $I): void
    {
        $I->wantTo('see own-account endpoints stay authenticated-only');

        // Even with guest access enabled platform-wide: a guest has no account
        Yii::$app->getModule('user')->settings->set('auth.allowGuestAccess', 1);

        $I->sendGet('account');
        $I->seeResponseCodeIs(401);

        $I->sendGet('account/blocked-users');
        $I->seeResponseCodeIs(401);
    }

    private function withCsrf(ApiTester $I): void
    {
        $rawToken = Yii::$app->security->generateRandomString();
        $I->setCookie('_csrf', $rawToken);
        $I->haveHttpHeader('X-CSRF-Token', Yii::$app->security->maskToken($rawToken));
    }

    public function testSavesTheColumnsChosenForATable(ApiTester $I): void
    {
        $I->wantTo('save and reset the columns a user chose for a data table');
        $I->amLoggedInAs(2);
        $this->withCsrf($I);
        $I->haveHttpHeader('Content-Type', 'application/json');

        $I->sendPut('account/table/admin-users', json_encode(['columns' => ['username', 'createdAt']]));
        $I->seeResponseCodeIs(200);
        $I->seeResponseEquals(json_encode(['columns' => ['username', 'createdAt']]));
        Assert::assertSame(['username', 'createdAt'], \humhub\components\table\TableSettings::columns('admin-users', User::findOne(2)));
        // Another user's choice is their own.
        Assert::assertNull(\humhub\components\table\TableSettings::columns('admin-users', User::findOne(1)));

        $I->sendPut('account/table/admin-users', json_encode(['columns' => null]));
        $I->seeResponseCodeIs(200);
        $I->seeResponseEquals(json_encode(['columns' => null]));
    }

    public function testRejectsAnInvalidColumnChoice(ApiTester $I): void
    {
        $I->amLoggedInAs(2);
        $this->withCsrf($I);
        $I->haveHttpHeader('Content-Type', 'application/json');

        $I->sendPut('account/table/admin-users', json_encode(['columns' => 'username']));
        $I->seeResponseCodeIs(422);

        $I->sendPut('account/table/admin-users', json_encode(['columns' => ['user name']]));
        $I->seeResponseCodeIs(422);

        $I->sendPut('account/table/Admin_Users', json_encode(['columns' => []]));
        $I->seeResponseCodeIs(404);
    }
}
