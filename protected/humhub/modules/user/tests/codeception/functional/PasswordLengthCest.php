<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2027 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\user\tests\codeception\functional;

use humhub\modules\user\models\User;
use user\FunctionalTester;

/**
 * A browser silently cuts a pasted password at the `maxlength` of the field, while the login accepts any length.
 */
class PasswordLengthCest
{
    public function testAccountFormsDoNotLimitThePassword(FunctionalTester $I)
    {
        $I->wantTo('ensure that the password fields of the account settings take long passwords');
        // Not an owner of a Space, who cannot delete the account
        $I->amUser3();

        foreach (['change-password', 'change-email', 'change-username', 'delete'] as $action) {
            $I->amOnRoute('/user/account/' . $action);
            $I->seeElement('input[type=password]');
            $I->dontSeeElement('input[type=password][maxlength]');
        }
    }

    public function testMustChangePasswordFormDoesNotLimitThePassword(FunctionalTester $I)
    {
        $I->wantTo('ensure that the forced password change takes long passwords');
        $I->amUser1();
        User::findOne(2)->setMustChangePassword(true);

        $I->amOnRoute('/user/must-change-password');
        $I->seeElement('input[type=password]');
        $I->dontSeeElement('input[type=password][maxlength]');
    }
}
