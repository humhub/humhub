<?php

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

class ManageCest
{
    public function testListsAreOnlySortedByUsername(FunctionalTester $I): void
    {
        $I->wantTo('ensure the friendship lists of my account can be sorted by username only');

        $I->enableFriendships();

        // Friends
        $this->addRequest('User2', 'Admin');
        $this->addRequest('Admin', 'User2');
        $this->addRequest('User2', 'User1');
        $this->addRequest('User1', 'User2');
        // Sent requests
        $this->addRequest('User2', 'User3');
        $this->addRequest('User2', 'AdminNotMember');
        // Received requests
        $this->addRequest('DisabledUser', 'User2');
        $this->addRequest('UnapprovedUser', 'User2');

        $I->amUser2();

        foreach (['/friendship/manage/list', '/friendship/manage/requests', '/friendship/manage/sent-requests'] as $route) {
            $I->amOnRoute($route, ['sort' => 'username']);
            $usernames = $I->grabMultiple('//table/tbody/tr/td[1]');
            Assert::assertCount(2, $usernames);

            $I->amOnRoute($route, ['sort' => '-username']);
            Assert::assertSame(array_reverse($usernames), $I->grabMultiple('//table/tbody/tr/td[1]'));

            $I->amOnRoute($route, ['sort' => 'email']);
            $usernames = $I->grabMultiple('//table/tbody/tr/td[1]');

            $I->amOnRoute($route, ['sort' => '-email']);
            Assert::assertSame($usernames, $I->grabMultiple('//table/tbody/tr/td[1]'), $route . ' must not be sorted by email');
        }
    }

    private function addRequest(string $username, string $friendUsername): void
    {
        Assert::assertTrue(Friendship::add(
            User::findOne(['username' => $username]),
            User::findOne(['username' => $friendUsername]),
        ));
    }
}
