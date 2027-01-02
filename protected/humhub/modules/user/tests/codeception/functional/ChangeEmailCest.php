<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2027 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\user\tests\codeception\functional;

use humhub\modules\user\models\User;
use PHPUnit\Framework\Assert;
use user\FunctionalTester;
use Yii;

class ChangeEmailCest
{
    public function testConfirmedEmailIsSaved(FunctionalTester $I)
    {
        $I->wantTo('ensure that the new e-mail address is saved after its confirmation');
        $I->amUser1();

        $this->confirm($I, 'new-user1@example.com');

        $I->see('new-user1@example.com');
        Assert::assertSame('new-user1@example.com', User::findOne(2)->email);
    }

    public function testConfirmedEmailIsSavedWithAnotherInvalidAttribute(FunctionalTester $I)
    {
        $I->wantTo('ensure that an attribute which is not valid anymore does not prevent the change');
        // The username of the user is too short since then
        Yii::$app->getModule('user')->minimumUsernameLength = 20;
        $I->amUser1();

        $this->confirm($I, 'new-user1@example.com');

        Assert::assertSame('new-user1@example.com', User::findOne(2)->email);
    }

    public function testInvalidEmailIsNotReportedAsChanged(FunctionalTester $I)
    {
        $I->wantTo('ensure that no success is shown if the e-mail address cannot be saved');
        $I->amUser1();
        $email = User::findOne(2)->email;

        $this->confirm($I, 'not-an-email');

        $I->dontSee('successfully changed');
        $I->seeResponseCodeIs(500);
        Assert::assertSame($email, User::findOne(2)->email);
    }

    private function confirm(FunctionalTester $I, string $email): void
    {
        $I->amOnRoute('/user/account/change-email-validate', [
            'email' => $email,
            'token' => md5(Yii::$app->settings->get('secret') . User::findOne(2)->guid . $email),
        ]);
    }
}
