<?php

namespace user\acceptance;

use Exception;
use user\AcceptanceTester;

class ProfileImageCest
{
    /**
     * Create Private Spaces
     *
     * @throws Exception
     */
    public function testBannerUploadAndDelete(AcceptanceTester $I): void
    {
        $I->wantToTest('the user banner upload');
        $I->amGoingTo('upload a new user banner');

        $I->amUser1();
        $I->amOnProfile();

        // Just to make sure there is no banner
        $this->deleteImage($I, '.profile-banner-image-container');

        $I->waitForElementVisible('.profile-banner-image-container .img-profile-header-background[src*="default_banner"]');
        $I->executeJS("$('.profile-banner-image-container .image-upload-buttons').css('opacity', 1);");
        $I->waitForElementVisible('.profile-banner-image-container .image-upload-buttons .profile-image-upload');
        $I->dontSeeElement('.profile-banner-image-container .image-upload-buttons .profile-image-delete');
        $I->dontSeeElement('.profile-banner-image-container .image-upload-buttons .profile-image-crop');

        $I->attachFile('.profile-banner-image-container .profile-upload-input', 'test.jpg');
        $I->waitForElementVisible('.profile-banner-image-container .img-profile-header-background:not([src*="default_banner"])');
        $I->dontSeeElement('.profile-banner-image-container .img-profile-header-background[src*="default_banner"]');
        $I->executeJS("$('.profile-banner-image-container .image-upload-buttons').css('opacity', 1);");
        $I->waitForElementVisible('.profile-banner-image-container .image-upload-buttons .profile-image-delete');
        $I->seeElement('.profile-banner-image-container .image-upload-buttons .profile-image-upload');
        $I->seeElement('.profile-banner-image-container .image-upload-buttons .profile-image-crop');

        $I->wantToTest('the deletion of the space banner');
        $I->amGoingTo('press the delete button');
        $I->click('.profile-banner-image-container .image-upload-buttons .profile-image-delete');
        $I->waitForText('Confirm image deletion', 10, '#globalModalConfirm');
        $I->click('Delete', '#globalModalConfirm');
        $I->waitForElementVisible('.profile-banner-image-container .img-profile-header-background[src*="default_banner"]');
        $I->executeJS("$('.profile-banner-image-container .image-upload-buttons').css('opacity', 1);");
        $I->waitForElementVisible('.profile-banner-image-container .image-upload-buttons .profile-image-upload');
        $I->dontSeeElement('.profile-banner-image-container .image-upload-buttons .profile-image-delete');
        $I->dontSeeElement('.profile-banner-image-container .image-upload-buttons .profile-image-crop');
    }

    /**
     * The buttons on an image are hidden by their opacity until the image is hovered: they stay in the Tab order
     * and show as soon as one of them has the focus
     */
    public function testButtonsShowOnKeyboardFocus(AcceptanceTester $I): void
    {
        $I->amUser1();
        $I->amOnProfile();

        foreach (['.profile-banner-image-container', '.profile-user-photo-container'] as $container) {
            $upload = $container . ' .image-upload-buttons .profile-image-upload';
            $I->waitForElement($upload);
            $I->executeJS('document.querySelector(' . json_encode($upload) . ').focus();');
            $I->waitForElementVisible($upload);
            $I->waitForJS('return document.activeElement.matches(' . json_encode($upload) . ');');
        }
    }

    /**
     * @throws Exception
     */
    public function testProfileImageUploadAndDelete(AcceptanceTester $I): void
    {
        $I->wantToTest('the user banner upload');
        $I->amGoingTo('upload a new user profile image');

        $I->amUser1();
        $I->amOnProfile();

        // Just to make sure there is no banner
        $this->deleteImage($I, '.profile-user-photo-container');

        $I->waitForElementVisible('.profile-user-photo-container .img-profile-header-background[src*="default_user"]');
        $I->executeJS("$('.profile-user-photo-container .image-upload-buttons').css('opacity', 1);");
        $I->waitForElementVisible('.profile-user-photo-container .image-upload-buttons .profile-image-upload');
        $I->dontSeeElement('.profile-user-photo-container .image-upload-buttons .profile-image-delete');
        $I->dontSeeElement('.profile-user-photo-container .image-upload-buttons .profile-image-crop');

        $I->attachFile('.profile-user-photo-container .profile-upload-input', 'test.jpg');
        $I->waitForElementVisible('.profile-user-photo-container .img-profile-header-background:not([src*="default_user"])');
        $I->dontSeeElement('.profile-user-photo-container .img-profile-header-background[src*="default_user"]');
        $I->executeJS("$('.profile-user-photo-container .image-upload-buttons').css('opacity', 1);");
        $I->waitForElementVisible('.profile-user-photo-container .image-upload-buttons .profile-image-delete');
        $I->seeElement('.profile-user-photo-container .image-upload-buttons .profile-image-upload');
        $I->seeElement('.profile-user-photo-container .image-upload-buttons .profile-image-crop');

        $I->wantToTest('the deletion of the space banner');
        $I->amGoingTo('press the delete button');
        $I->click('.profile-user-photo-container .image-upload-buttons .profile-image-delete');
        $I->waitForText('Confirm image deletion', 10, '#globalModalConfirm');
        $I->click('Delete', '#globalModalConfirm');
        $I->waitForElementVisible('.profile-user-photo-container .img-profile-header-background[src*="default_user"]');
        $I->executeJS("$('.profile-user-photo-container .image-upload-buttons').css('opacity', 1);");
        $I->waitForElementVisible('.profile-user-photo-container .image-upload-buttons .profile-image-upload');
        $I->dontSeeElement('.profile-user-photo-container .image-upload-buttons .profile-image-delete');
        $I->dontSeeElement('.profile-user-photo-container .image-upload-buttons .profile-image-crop');
    }

    public function testBannerCrop(AcceptanceTester $I): void
    {
        $I->wantToTest('the user banner upload');
        $I->amGoingTo('upload a new user banner');

        $I->amUser1();
        $I->amOnProfile();

        // Just to make sure there is no banner
        $this->deleteImage($I, '.profile-banner-image-container');

        $I->waitForElementVisible('.profile-banner-image-container .img-profile-header-background[src*="default_banner"]');
        $I->attachFile('.profile-banner-image-container .profile-upload-input', 'test.jpg');
        $I->wait(2);
        $I->executeJS("$('.profile-banner-image-container .image-upload-buttons').css('opacity', 1);");
        $I->waitForElementVisible('.profile-banner-image-container .profile-image-crop');
        $I->click('.profile-banner-image-container .profile-image-crop');

        $I->waitForText('Modify image', 10, '#globalModal');
        $I->click('Save', '#globalModal');
        $I->seeSuccess();
    }

    public function testProfileImageCrop(AcceptanceTester $I): void
    {
        $I->wantToTest('the space banner upload');
        $I->amGoingTo('upload a new space banner');

        $I->amUser1();
        $I->amOnProfile();

        // Just to make sure there is no banner
        $this->deleteImage($I, '.profile-user-photo-container');

        $I->waitForElementVisible('.profile-user-photo-container .img-profile-header-background[src*="default_user"]');
        $I->attachFile('.profile-user-photo-container .profile-upload-input', 'test.jpg');
        $I->wait(2);
        $I->executeJS("$('.profile-user-photo-container .image-upload-buttons').css('opacity', 1);");
        $I->waitForElementVisible('.profile-user-photo-container .profile-image-crop');
        $I->click('.profile-user-photo-container .profile-image-crop');

        $I->waitForText('Modify image', 10, '#globalModal');
        $I->click('Save', '#globalModal');
        $I->seeSuccess();
    }

    public function testUploadInvalidFile(AcceptanceTester $I): void
    {
        $I->wantToTest('the user banner upload');
        $I->amGoingTo('upload a new user banner');

        $I->amUser1();
        $I->amOnProfile();

        // Just to make sure there is no banner
        $I->attachFile('.profile-banner-image-container .profile-upload-input', 'test.txt');
        $I->seeError();
    }

    private function deleteImage(AcceptanceTester $I, string $containerClass): void
    {
        $I->jsClick($containerClass . ' .image-upload-buttons .btn-danger');
        $I->wait(1);
        $I->click('Delete', '#globalModalConfirm');
        $I->wait(1);
    }
}
