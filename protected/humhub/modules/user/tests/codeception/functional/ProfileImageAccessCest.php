<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2017 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 *
 */

namespace user\functional;

use humhub\modules\admin\permissions\ManageUsers;
use humhub\modules\user\models\User;
use user\FunctionalTester;
use Yii;

class ProfileImageAccessCest
{
    public function testUploadAccessForCurrentUser(FunctionalTester $I): void
    {
        $I->wantTo('ensure that system admins can access profile image upload if adminCanChangeUserProfileImages is active');

        $I->amUser2();

        $user2 = User::findOne(['id' => 3]);

        $I->amOnRoute('/user/profile', ['cguid' => $user2->guid]);
        $I->seeElement('.image-upload-buttons');

        $I->amOnRoute('/user/image/upload', ['cguid' => $user2->guid]);
        $I->seeResponseCodeIs(200);
    }

    public function testUploadAccessForOtherUser(FunctionalTester $I): void
    {
        $I->wantTo('ensure that other users can not access profile image upload');

        $I->amUser1();

        $user2 = User::findOne(['id' => 3]);

        $I->amOnRoute('/user/profile', ['cguid' => $user2->guid]);
        $I->dontSeeElement('.image-upload-buttons');

        $I->amOnRoute('/user/image/upload', ['cguid' => $user2->guid]);
        $I->seeResponseCodeIs(403);

        // A denied request must not log the user out
        $I->amOnRoute('/dashboard/dashboard');
        $I->seeResponseCodeIs(200);
        $I->dontSeeInCurrentUrl('login');
    }

    public function testUploadAccessForSystemAdminWithGlobalEditActive(FunctionalTester $I): void
    {
        $I->wantTo('ensure that system admins can access profile image upload if adminCanChangeUserProfileImages is active');

        Yii::$app->getModule('user')->adminCanChangeUserProfileImages = true;

        $I->amAdmin();

        $user2 = User::findOne(['id' => 3]);

        $I->amOnRoute('/user/profile', ['cguid' => $user2->guid]);
        $I->seeElement('.image-upload-buttons');

        $I->amOnRoute('/user/image/upload', ['cguid' => $user2->guid]);
        $I->seeResponseCodeIs(200);
    }

    public function testUploadAccessForSystemAdminWithGlobalEditInactive(FunctionalTester $I): void
    {
        $I->wantTo('ensure that system admins can not access profile image upload if adminCanChangeUserProfileImages is not active');

        Yii::$app->getModule('user')->adminCanChangeUserProfileImages = false;

        $I->amAdmin();

        $user2 = User::findOne(['id' => 3]);

        $I->amOnRoute('/user/profile', ['cguid' => $user2->guid]);
        $I->dontSeeElement('.image-upload-buttons');

        $I->amOnRoute('/user/image/upload', ['cguid' => $user2->guid]);
        $I->seeResponseCodeIs(403);

        // A denied request must not log the user out
        $I->amOnRoute('/dashboard/dashboard');
        $I->seeResponseCodeIs(200);
        $I->dontSeeInCurrentUrl('login');
    }

    public function testUserManagerOnlyChangesImagesOfAdministrableUsers(FunctionalTester $I): void
    {
        $I->wantTo('ensure that user managers change only the images of users whose admin permissions they hold');

        Yii::$app->getModule('user')->adminCanChangeUserProfileImages = true;
        $I->setGroupPermission(3, new ManageUsers());

        $I->amUser2();

        $user1 = User::findOne(['id' => 2]);
        $admin = User::findOne(['id' => 1]);

        $I->amOnRoute('/user/profile', ['cguid' => $user1->guid]);
        $I->seeElement('.image-upload-buttons');
        $I->seeElement('a[href*="admin%2Fuser%2Fedit"]');

        $I->amOnRoute('/user/profile', ['cguid' => $admin->guid]);
        $I->seeElement('#user-header-controls-menu');
        $I->dontSeeElement('.image-upload-buttons');
        $I->dontSeeElement('a[href*="admin%2Fuser%2Fedit"]');

        $I->amOnRoute('/user/image/upload', ['cguid' => $user1->guid]);
        $I->seeResponseCodeIs(200);
        $I->amOnRoute('/user/image/upload', ['cguid' => $admin->guid]);
        $I->seeResponseCodeIs(403);
    }

    /**
     * The buttons on the cover and the profile image are in the Tab order and say which image they act on
     * (WCAG 2.1.1, 4.1.2)
     */
    public function testImageButtonsAreNamed(FunctionalTester $I): void
    {
        $I->amUser2();
        $I->amOnRoute('/user/profile', ['cguid' => User::findOne(['id' => 3])->guid]);

        foreach (['.profile-banner-image-container' => 'cover image', '.profile-user-photo-container' => 'profile image'] as $box => $name) {
            $buttons = $box . ' .image-upload-buttons ';
            $I->seeElement($buttons . 'span.profile-image-upload[role="button"][tabindex="0"][aria-label="Upload ' . $name . '"]');
            $I->seeElement($buttons . 'button.profile-image-crop[aria-label="Edit ' . $name . '"]');
            $I->seeElement($buttons . 'button.profile-image-delete[aria-label="Delete ' . $name . '"]');
        }
    }
}
