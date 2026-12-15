<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\user\tests\codeception\functional;

use user\FunctionalTester;
use Yii;

class ChangeUsernameCest
{
    public function testUsernameFieldFollowsTheDefaultLimit(FunctionalTester $I)
    {
        $I->wantTo('ensure that the new username field takes as many characters as the rule allows');
        $I->amUser1();
        $I->amOnRoute('/user/account/change-username');
        $I->seeElement('#accountchangeusername-newusername', ['maxlength' => '50']);
    }

    public function testUsernameFieldFollowsARaisedLimit(FunctionalTester $I)
    {
        $I->wantTo('ensure that the new username field follows a raised maximum username length');
        Yii::$app->getModule('user')->maximumUsernameLength = 100;
        $I->amUser1();
        $I->amOnRoute('/user/account/change-username');
        $I->seeElement('#accountchangeusername-newusername', ['maxlength' => '100']);
    }
}
