<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2017 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 *
 */

namespace user\functional;

use humhub\modules\user\models\User;
use user\FunctionalTester;

class UserAccessCest
{
    public function testDisabledUserAccess(FunctionalTester $I): void
    {
        $I->wantTo('ensure that disabled users have no access');

        $I->amUser2();
        $I->amGoingTo('to deactivate the current user');

        $user = User::findOne(3);
        $user->status = User::STATUS_DEACTIVATED;
        $user->save();

        $I->amOnRoute('/dashboard/dashboard');
        $I->see('Sign In');
    }

    public function testNeedApprovalUserAccess(FunctionalTester $I): void
    {
        $I->wantTo('ensure that see admin information permission works');

        $I->amUser2();
        $I->amGoingTo('to deactivate the current user');

        $user = User::findOne(3);
        $user->status = User::STATUS_NEED_APPROVAL;
        $user->save();

        $I->amOnRoute('/dashboard/dashboard');
        $I->see('Sign In');
    }
}
