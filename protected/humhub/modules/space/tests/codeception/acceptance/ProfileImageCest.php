<?php

namespace space\acceptance;

use Exception;
use space\AcceptanceTester;

class ProfileImageCest
{
    /**
     * Create Private Spaces
     *
     * @throws Exception
     */
    public function testBannerUploadAndDelete(AcceptanceTester $I): void
    {
        $I->amSpaceAdmin();

        $I->wantToTest('the space banner upload');
        $I->amGoingTo('upload a new space banner');

        // Just to make sure there is no banner
        $this->deleteImage($I, '.profile-banner-image-container');

        $I->waitForElementVisible('.profile-banner-image-container .img-profile-header-background[src*="default_banner"]');
        $I->executeJS("$('.profile-banner-image-container .image-upload-buttons').css('opacity', 1);");
        $I->waitForElementVisible('.profile-banner-image-container .image-upload-buttons .profile-image-upload');
        $I->dontSeeElement('.profile-banner-image-container .image-upload-buttons .profile-image-edit');

        $I->attachFile('.profile-banner-image-container .profile-upload-input', 'test.jpg');
        $I->waitForElementVisible('.profile-banner-image-container .img-profile-header-background:not([src*="default_banner"])');
        $I->dontSeeElement('.profile-banner-image-container .img-profile-header-background[src*="default_banner"]');
        $I->wait(1);
        $I->executeJS("$('.profile-banner-image-container .image-upload-buttons').css('opacity', 1);");
        $I->waitForElementVisible('.profile-banner-image-container .image-upload-buttons .profile-image-delete');
        $I->seeElement('.profile-banner-image-container .image-upload-buttons .profile-image-upload');
        $I->seeElement('.profile-banner-image-container .image-upload-buttons .profile-image-edit');

        $I->wantToTest('the deletion of the space banner');
        $I->amGoingTo('press the delete button');
        $I->click('.profile-banner-image-container .image-upload-buttons .btn-danger');
        $I->waitForText('Confirm image deletion', 10, '#globalModalConfirm');
        $I->click('Delete', '#globalModalConfirm');
        $I->waitForElementVisible('.profile-banner-image-container .img-profile-header-background[src*="default_banner"]');
        $I->executeJS("$('.profile-banner-image-container .image-upload-buttons').css('opacity', 1);");
        $I->waitForElementVisible('.profile-banner-image-container .image-upload-buttons .btn-accent');
        $I->dontSeeElement('.profile-banner-image-container .image-upload-buttons .profile-image-edit');
    }

    /**
     * @throws Exception
     */
    public function testProfileImageUploadAndDelete(AcceptanceTester $I): void
    {
        $I->amSpaceAdmin();

        $I->wantToTest('the space profile image upload');
        $I->amGoingTo('upload a new space profile image');

        // Just to make sure there is no image
        $this->deleteImage($I, '.profile-user-photo-container');

        $I->waitForElementVisible('.profile-user-photo-container .space-acronym');
        $I->wait(2); // wait for animation
        $I->see('S2', '.profile-user-photo-container .space-acronym');
        $I->executeJS("$('.profile-user-photo-container .image-upload-buttons').css('opacity', 1);");
        $I->waitForElementVisible('.profile-user-photo-container .image-upload-buttons .btn-accent');
        $I->dontSeeElement('.profile-user-photo-container .image-upload-buttons .profile-image-edit');

        $I->attachFile('.profile-user-photo-container .profile-upload-input', 'test.jpg');
        $I->wait(2);
        $I->dontSeeElement('.profile-user-photo-container .space-profile-acronym-2 space-acronym');
        $I->executeJS("$('.profile-user-photo-container .image-upload-buttons').css('opacity', 1);");
        $I->waitForElementVisible('.profile-user-photo-container .image-upload-buttons .profile-image-delete');
        $I->seeElement('.profile-user-photo-container .image-upload-buttons .btn-accent');
        $I->seeElement('.profile-user-photo-container .image-upload-buttons .profile-image-edit');

        $I->wantToTest('the deletion of the space profile image');
        $I->amGoingTo('press the delete button');

        $I->click('.profile-user-photo-container .image-upload-buttons .btn-danger');
        $I->waitForText('Confirm image deletion', 10, '#globalModalConfirm');
        $I->click('Delete', '#globalModalConfirm');

        $I->waitForElementVisible('.profile-user-photo-container .space-acronym');
        $I->wait(2); // wait for animation
        $I->see('S2', '.profile-user-photo-container .space-acronym');
        $I->executeJS("$('.profile-user-photo-container .image-upload-buttons').css('opacity', 1);");
        $I->waitForElementVisible('.profile-user-photo-container .image-upload-buttons .btn-accent');
        $I->dontSeeElement('.profile-user-photo-container .image-upload-buttons .profile-image-edit');
    }

    public function testUploadInvalidFile(AcceptanceTester $I): void
    {
        $I->wantToTest('the user banner upload');
        $I->amGoingTo('upload a new user banner');

        $I->amSpaceAdmin();

        // Just to make sure there is no banner
        $I->attachFile('.profile-banner-image-container .profile-upload-input', 'test.txt');
        $I->seeError();
    }

    public function testBannerCrop(AcceptanceTester $I): void
    {
        $I->amSpaceAdmin();

        $I->wantToTest('the space banner upload');
        $I->amGoingTo('upload a new space banner');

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
        $I->amSpaceAdmin();

        $I->wantToTest('the space banner upload');
        $I->amGoingTo('upload a new space banner');

        // Just to make sure there is no banner
        $this->deleteImage($I, '.profile-user-photo-container');

        $I->waitForElementVisible('.profile-user-photo-container .space-acronym');
        $I->attachFile('.profile-user-photo-container .profile-upload-input', 'test.jpg');
        $I->wait(2);
        $I->executeJS("$('.profile-user-photo-container .image-upload-buttons').css('opacity', 1);");
        $I->waitForElementVisible('.profile-user-photo-container .profile-image-crop');
        $I->click('.profile-user-photo-container .profile-image-crop');

        $I->waitForText('Modify image', 10, '#globalModal');
        $I->click('Save', '#globalModal');
        $I->seeSuccess();
    }

    private function deleteImage(AcceptanceTester $I, string $containerClass): void
    {
        $I->jsClick($containerClass . ' .image-upload-buttons .btn-danger');
        $I->wait(1);
        $I->click('Delete', '#globalModalConfirm');
        $I->wait(1);
    }
}
