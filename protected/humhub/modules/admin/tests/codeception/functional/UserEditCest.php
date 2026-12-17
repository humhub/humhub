<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace admin\functional;

use admin\FunctionalTester;
use humhub\compat\HForm;
use humhub\modules\user\models\Password;
use humhub\modules\user\models\User;
use PHPUnit\Framework\Assert;
use yii\base\Event;

/**
 * Editing a user in the administration: the pills Account and Profile of the card
 */
class UserEditCest
{
    public function testTheAccountPill(FunctionalTester $I): void
    {
        $I->amAdmin();
        $I->amOnRoute('/admin/user/edit', ['id' => 2]);

        $I->see('Account', '.content-card .nav-pills-secondary .nav-link.active');
        $I->see('Profile', '.content-card .nav-pills-secondary .nav-link:not(.active)');
        $I->dontSeeElement('#profile-firstname');
        // Groups of an accordion: "General" open, the others closed
        $I->see('General', '.form-collapsible-fields .form-collapsible-fields-label:not(.collapsed)');
        $I->seeElement('.form-collapsible-fields fieldset.show #usereditform-username');
        $I->see('Access & Visibility', '.form-collapsible-fields .form-collapsible-fields-label.collapsed');
        $I->seeElement('.form-collapsible-fields fieldset.collapse:not(.show) #usereditform-status');
        $I->see('Password', '.form-collapsible-fields .form-collapsible-fields-label.collapsed');
        $I->seeElement('.form-collapsible-fields fieldset.collapse:not(.show) #passwordeditform-newpassword');
        // Each group's fieldset is named by its title (WCAG 1.3.1), not by the unsaved dot next to it
        $fieldsets = $I->grabMultiple('.form-collapsible-fields fieldset', 'aria-labelledby');
        Assert::assertCount(3, $fieldsets);
        foreach (['General', 'Access & Visibility', 'Password'] as $index => $title) {
            Assert::assertNotEmpty($fieldsets[$index]);
            $I->see($title, '.form-collapsible-fields-label > label#' . $fieldsets[$index]);
        }
        $I->seeElement('button[name=delete]');

        // Profile data in the request is not of this pill
        $I->submitForm('.content-card form', [
            'UserEditForm[username]' => 'User2Renamed',
            'Profile[firstname]' => 'Ignored',
        ], 'save');

        $I->seeCurrentUrlMatches('~admin%2Fuser%2Fedit~');
        $I->dontSeeCurrentUrlMatches('~tab=~');
        $user = User::findOne(['id' => 2]);
        Assert::assertSame('User2Renamed', $user->username);
        Assert::assertNotSame('Ignored', $user->profile->firstname);
    }

    public function testTheProfilePill(FunctionalTester $I): void
    {
        $I->amAdmin();
        $I->amOnRoute('/admin/user/edit', ['id' => 2, 'tab' => 'profile']);

        $I->see('Profile', '.content-card .nav-pills-secondary .nav-link.active');
        $I->dontSeeElement('#usereditform-username');
        $I->dontSeeElement('#passwordeditform-newpassword');
        $I->dontSeeElement('button[name=delete]');
        // One group per category, the first one open
        $I->seeElement('.form-collapsible-fields fieldset.show #profile-firstname');
        $I->see('Communication', '.form-collapsible-fields .form-collapsible-fields-label.collapsed');

        $I->submitForm('.content-card form', [
            'Profile[firstname]' => 'Peter',
            'UserEditForm[username]' => 'Ignored',
        ], 'save');

        $I->seeCurrentUrlMatches('~tab=profile~');
        $user = User::findOne(['id' => 2]);
        Assert::assertSame('Peter', $user->profile->firstname);
        Assert::assertNotSame('Ignored', $user->username);
    }

    public function testAddingAUserIsOneForm(FunctionalTester $I): void
    {
        $I->amAdmin();
        $I->amOnRoute('/admin/user/add');

        $I->dontSeeElement('.content-card form[data-ui-widget]');
        $I->dontSeeElement('.content-card .nav-pills-secondary');
        // Two groups of an accordion, both open
        $I->see('Account', '.form-collapsible-fields .form-collapsible-fields-label:not(.collapsed)');
        $I->seeElement('.form-collapsible-fields fieldset.show #user-username');
        $I->seeElement('.form-collapsible-fields fieldset.show #password-newpassword');
        $I->see('Profile', '.form-collapsible-fields .form-collapsible-fields-label:not(.collapsed)');
        $I->seeElement('.form-collapsible-fields fieldset.show #profile-firstname');
        $I->dontSeeElement('.content-card legend');

        $I->submitForm('.content-card form', [
            'User[username]' => 'AddedByAdmin',
            'User[email]' => 'added-by-admin@example.com',
            'Password[newPassword]' => 'SecretPW123!',
            'Password[newPasswordConfirm]' => 'SecretPW123!',
            'Profile[firstname]' => 'Added',
            'Profile[lastname]' => 'User',
        ], 'save');

        $user = User::findOne(['username' => 'AddedByAdmin']);
        Assert::assertNotNull($user);
        // On to the pills of the new user
        $I->seeCurrentUrlMatches('~admin%2Fuser%2Fedit~');
        $I->see('Edit user: Added User');
    }

    public function testAReservedUsernameIsRefused(FunctionalTester $I): void
    {
        $I->amAdmin();
        $I->amOnRoute('/admin/user/edit', ['id' => 2]);
        $I->submitForm('.content-card form', ['UserEditForm[username]' => 'Deleted-2'], 'save');

        $I->see('Usernames starting with "deleted-" are reserved.', '.field-usereditform-username');
        Assert::assertSame('User1', User::findOne(['id' => 2])->username);

        $I->amOnRoute('/admin/user/add');
        $I->submitForm('.content-card form', [
            'User[username]' => 'deleted-99',
            'User[email]' => 'reserved@example.com',
            'Password[newPassword]' => 'SecretPW123!',
            'Password[newPasswordConfirm]' => 'SecretPW123!',
            'Profile[firstname]' => 'Reserved',
            'Profile[lastname]' => 'User',
        ], 'save');

        $I->see('Usernames starting with "deleted-" are reserved.', '.field-user-username');
        Assert::assertNull(User::findOne(['email' => 'reserved@example.com']));
    }

    public function testAnUnknownPill(FunctionalTester $I): void
    {
        $I->amAdmin();
        $I->amOnRoute('/admin/user/edit', ['id' => 2, 'tab' => 'unknown']);
        $I->seeResponseCodeIs(404);
    }

    public function testThePartsAModuleRemovesAreNeitherShownNorSaved(FunctionalTester $I): void
    {
        // As e.g. limited-user-admin does for a user manager without these rights
        $handler = function (Event $event): void {
            $elements = &$event->sender->definition['elements'];
            unset($elements['Profile'], $elements['Password']);
        };
        Event::on(HForm::class, HForm::EVENT_AFTER_INIT, $handler);

        try {
            $passwordHash = Password::findOne(['user_id' => 2])->password;

            $I->amAdmin();
            $I->amOnRoute('/admin/user/edit', ['id' => 2]);
            // A single pill is not shown
            $I->dontSeeElement('.content-card .nav-pills-secondary');
            $I->seeElement('#usereditform-username');
            $I->dontSeeElement('#passwordeditform-newpassword');

            $I->submitForm('.content-card form', [
                'PasswordEditForm[newPassword]' => 'Ignored123',
                'PasswordEditForm[newPasswordConfirm]' => 'Ignored123',
            ], 'save');
            Assert::assertSame($passwordHash, Password::findOne(['user_id' => 2])->password);

            $I->amOnRoute('/admin/user/edit', ['id' => 2, 'tab' => 'profile']);
            $I->seeResponseCodeIs(404);
        } finally {
            Event::off(HForm::class, HForm::EVENT_AFTER_INIT, $handler);
        }
    }

    public function testAFieldAModuleMakesReadonlyIsNotSaved(FunctionalTester $I): void
    {
        // The account fields are grouped only for the output, after the request was loaded
        $handler = function (Event $event): void {
            $event->sender->definition['elements']['User']['elements']['status']['readonly'] = true;
        };
        Event::on(HForm::class, HForm::EVENT_AFTER_INIT, $handler);

        try {
            $I->amAdmin();
            $I->amOnRoute('/admin/user/edit', ['id' => 2]);
            $I->seeElement('.form-collapsible-fields #usereditform-status[disabled]');

            $I->submitForm('.content-card form', [
                'UserEditForm[status]' => User::STATUS_DISABLED,
            ], 'save');
            Assert::assertSame(User::STATUS_ENABLED, User::findOne(['id' => 2])->status);
        } finally {
            Event::off(HForm::class, HForm::EVENT_AFTER_INIT, $handler);
        }
    }
}
