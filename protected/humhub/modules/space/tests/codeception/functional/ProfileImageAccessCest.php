<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2017 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 *
 */

namespace space\functional;

use humhub\modules\space\models\Space;
use space\FunctionalTester;

class ProfileImageAccessCest
{
    public function testUploadAccessForSpaceAdmin(FunctionalTester $I): void
    {
        $I->wantTo('ensure that space admins can access profile image upload');
        $I->assertSpaceAccessTrue(Space::USERGROUP_ADMIN, '/space/manage/image/upload');
    }

    public function testUploadAccessForGuest(FunctionalTester $I): void
    {
        $I->wantTo('ensure that space guest cannot access profile image upload');
        $I->assertSpaceAccessFalse(Space::USERGROUP_GUEST, '/space/manage/image/upload');
    }

    public function testUploadAccessForMember(FunctionalTester $I): void
    {
        $I->wantTo('ensure that space member cannot access profile image upload');
        $I->assertSpaceAccessFalse(Space::USERGROUP_MEMBER, '/space/manage/image/upload');
    }

    public function testUploadAccessForUser(FunctionalTester $I): void
    {
        $I->wantTo('ensure that space user cannot access profile image upload');
        $I->assertSpaceAccessFalse(Space::USERGROUP_USER, '/space/manage/image/upload');
    }

    public function testUploadAccessForModerator(FunctionalTester $I): void
    {
        $I->wantTo('ensure that space moderator cannot access profile image upload');
        $I->assertSpaceAccessFalse(Space::USERGROUP_MODERATOR, '/space/manage/image/upload');
    }

    /**
     * The buttons on the cover and the Space image are in the Tab order and say which image they act on
     * (WCAG 2.1.1, 4.1.2)
     */
    public function testImageButtonsAreNamed(FunctionalTester $I): void
    {
        $I->amAdmin();
        $I->amOnRoute('/space/space/home', ['cguid' => Space::findOne(['id' => 1])->guid]);

        foreach (['.profile-banner-image-container' => 'cover image', '.profile-user-photo-container' => 'Space image'] as $box => $name) {
            $buttons = $box . ' .image-upload-buttons ';
            $I->seeElement($buttons . 'span.profile-image-upload[role="button"][tabindex="0"][aria-label="Upload ' . $name . '"]');
            $I->seeElement($buttons . 'button.profile-image-crop[aria-label="Edit ' . $name . '"]');
            $I->seeElement($buttons . 'button.profile-image-delete[aria-label="Delete ' . $name . '"]');
        }
    }
}
