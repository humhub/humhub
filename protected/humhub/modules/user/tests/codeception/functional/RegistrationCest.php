<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2018 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\user\tests\codeception\functional;

use humhub\modules\user\models\Invite;
use humhub\modules\user\models\User;
use user\FunctionalTester;
use Yii;

class RegistrationCest
{
    public function _before(\FunctionalTester $I): void
    {
        Yii::$app->getModule('user')->settings->set('auth.anonymousRegistration', 1);
        Yii::$app->getModule('user')->settings->set('auth.needApproval', false);
    }

    public function testRegisterInvalidEmail(FunctionalTester $I): void
    {
        $I->amOnRoute('user/auth/register');

        $I->see('Sign up');
        $I->fillField('#register-email', 'wrongEmail');
        $I->click('.btn-primary', '#invite-form');
        $I->see('Email is not a valid email address.');
    }

    public function testRegister(FunctionalTester $I): void
    {
        $I->amOnRoute('user/auth/register');

        $I->see('Sign up');
        $I->fillField('#register-email', 'mytestmail@test.de');
        $I->click('.btn-primary', '#invite-form');
        $I->see('Almost there!');

        $I->assertMailSent(1);
        $I->assertEqualsLastEmailSubject('Welcome to HumHub Test');

        $matches = [];
        preg_match('/(index-test.php.*)/', (string) $I->grapLastEmailText(), $matches);

        $I->amOnPage(trim($matches[0]));
        $I->see('Account registration');
        // The profile fields say their purpose (WCAG 1.3.5)
        $I->seeElement('#profile-firstname', ['autocomplete' => 'given-name']);
        $I->seeElement('#profile-lastname', ['autocomplete' => 'family-name']);

        $I->fillField('#user-username', 'RegistrationUser');
        $I->fillField('#password-newpassword', 'MyPassword');
        $I->fillField('#password-newpasswordconfirm', 'MyPassword');

        $I->fillField('#profile-firstname', 'Registration');
        $I->fillField('#profile-lastname', 'User');

        $I->click('.btn-primary', '#create-account-form');
        $I->seeRecord(User::class, [
            'email' => 'mytestmail@test.de',
            'username' => 'RegistrationUser',
        ]);
    }

    /**
     * A validated invite token is an authorization independent of the global
     * "New users can register" (auth.anonymousRegistration) setting — the
     * registration form fields must still be rendered for it.
     *
     * Regression test for https://github.com/humhub/humhub/pull/8283:
     * disabling anonymousRegistration used to also hide the form on an
     * otherwise valid invite-by-e-mail link.
     */
    public function testRegisterWithInviteTokenWhenSelfRegistrationDisabled(FunctionalTester $I): void
    {
        Yii::$app->getModule('user')->settings->set('auth.anonymousRegistration', 0);

        $invite = new Invite([
            'email' => 'invited-user@test.de',
            'source' => Invite::SOURCE_INVITE,
        ]);
        $invite->save(false);

        $I->amOnRoute('/user/registration', ['token' => $invite->token]);

        $I->see('Account registration');
        $I->seeElement('#user-username');
        $I->seeElement('#password-newpassword');

        $I->fillField('#user-username', 'InvitedUser');
        $I->fillField('#password-newpassword', 'MyPassword');
        $I->fillField('#password-newpasswordconfirm', 'MyPassword');
        $I->fillField('#profile-firstname', 'Invited');
        $I->fillField('#profile-lastname', 'User');

        $I->click('.btn-primary', '#create-account-form');
        $I->seeRecord(User::class, [
            'email' => 'invited-user@test.de',
            'username' => 'InvitedUser',
        ]);
    }

    public function testAReservedUsernameIsRefused(FunctionalTester $I): void
    {
        $invite = new Invite([
            'email' => 'reserved-user@test.de',
            'source' => Invite::SOURCE_SELF,
        ]);
        $invite->save(false);

        $I->amOnRoute('/user/registration', ['token' => $invite->token]);
        $I->fillField('#user-username', 'Deleted-1');
        $I->fillField('#password-newpassword', 'MyPassword');
        $I->fillField('#password-newpasswordconfirm', 'MyPassword');
        $I->fillField('#profile-firstname', 'Reserved');
        $I->fillField('#profile-lastname', 'User');
        $I->click('.btn-primary', '#create-account-form');

        $I->see('Usernames starting with "deleted-" are reserved.', '.field-user-username');
        $I->dontSeeRecord(User::class, ['email' => 'reserved-user@test.de']);
    }
}
