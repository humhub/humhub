<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2023 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\user\tests\codeception\functional;

use tests\codeception\_pages\LoginPage;
use user\FunctionalTester;
use Yii;

class ForgotPasswordLinkCest
{
    public function testDefaultForgotPasswordLink(FunctionalTester $I): void
    {
        $I->wantTo('ensure that default forgot password link works');
        $loginPage = LoginPage::openBy($I);
        $loginPage->openPasswordStep('admin');
        $I->see('Forgot password?');
        $I->click('Forgot password?');
        $I->see('Password recovery');
    }

    public function testDisabledForgotPasswordLink(FunctionalTester $I): void
    {
        $I->wantTo('ensure that forgot password link missing when disabled');
        Yii::$app->getModule('user')->passwordRecoveryRoute = null;
        $loginPage = LoginPage::openBy($I);
        $loginPage->openPasswordStep('admin');
        $I->dontSee('Forgot password?');
    }

    public function testExternalForgotPasswordLink(FunctionalTester $I): void
    {
        $I->wantTo('ensure that external forgot password link works');
        Yii::$app->getModule('user')->passwordRecoveryRoute = 'https://some.external.link';
        $loginPage = LoginPage::openBy($I);
        $loginPage->openPasswordStep('admin');
        $I->seeLink('Forgot password?', 'https://some.external.link');
    }
}
