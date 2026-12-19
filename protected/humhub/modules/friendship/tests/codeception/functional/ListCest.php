<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace friendship\functional;

use friendship\FunctionalTester;
use humhub\modules\friendship\models\Friendship;
use humhub\modules\user\models\User;
use PHPUnit\Framework\Assert;
use tests\codeception\_support\HumHubDbTestCase;

class ListCest
{
    public function _before(FunctionalTester $I): void
    {
        HumHubDbTestCase::allowGuestAccess();
        $I->enableFriendships();

        // All fixture users are visible to registered users only
        $this->makeFriends('User1', 'User2');
        $this->makeFriends('User1', 'User3');
    }

    public function testGuestCannotListFriendsOfRestrictedProfile(FunctionalTester $I): void
    {
        $I->wantTo('ensure a guest cannot list the friends of a profile visible to registered users only');

        $I->amOnRoute('/friendship/list/popup', ['userId' => 2]);
        $I->seeResponseCodeIs(401);
        $I->dontSee('Sara Tester');
    }

    public function testGuestListsVisibleFriendsOfPublicProfile(FunctionalTester $I): void
    {
        $I->wantTo('ensure a guest lists only the friends visible to guests of a public profile');

        User::findOne(['id' => 2])->updateAttributes(['visibility' => User::VISIBILITY_ALL]);
        User::findOne(['id' => 4])->updateAttributes(['visibility' => User::VISIBILITY_ALL]);

        $I->amOnRoute('/friendship/list/popup', ['userId' => 2]);
        $I->seeResponseCodeIs(200);
        $I->see('Andreas Tester');
        $I->dontSee('Sara Tester');

        $I->amOnRoute('/user/profile', ['cguid' => User::findOne(['id' => 2])->guid]);
        $I->seeResponseCodeIs(200);
        $I->seeElement('#profile-friends-panel [data-bs-title="Andreas Tester"]');
        $I->dontSeeElement('#profile-friends-panel [data-bs-title="Sara Tester"]');
        Assert::assertSame('1', $I->grabTextFrom('//div[contains(@class, "entry")][span[@class="title"][normalize-space()="Friends"]]/span[contains(@class, "count")]'));
    }

    public function testUserListsVisibleFriends(FunctionalTester $I): void
    {
        $I->wantTo('ensure a user does not list invisible friends of another user');

        User::findOne(['id' => 3])->updateAttributes(['visibility' => User::VISIBILITY_HIDDEN]);

        $I->amUser3();
        $I->amOnRoute('/friendship/list/popup', ['userId' => 2]);
        $I->seeResponseCodeIs(200);
        $I->see('Andreas Tester');
        $I->dontSee('Sara Tester');
    }

    public function testInactiveUser(FunctionalTester $I): void
    {
        $I->wantTo('ensure the friends of an inactive user cannot be listed');

        $this->makeFriends('DisabledUser', 'User2');

        $I->amUser2();
        $I->amOnRoute('/friendship/list/popup', ['userId' => 5]);
        $I->seeResponseCodeIs(404);
    }

    public function testFriendshipDisabled(FunctionalTester $I): void
    {
        $I->wantTo('ensure friends cannot be listed while the friendship system is disabled');

        $I->enableFriendships(false);

        $I->amUser3();
        $I->amOnRoute('/friendship/list/popup', ['userId' => 2]);
        $I->seeResponseCodeIs(404);
    }

    private function makeFriends(string $username, string $friendUsername): void
    {
        $user = User::findOne(['username' => $username]);
        $friend = User::findOne(['username' => $friendUsername]);
        Friendship::add($user, $friend);
        Friendship::add($friend, $user);
    }
}
