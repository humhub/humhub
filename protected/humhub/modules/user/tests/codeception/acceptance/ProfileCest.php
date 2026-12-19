<?php

namespace user\acceptance;

use humhub\modules\user\models\fieldtype\Checkbox;
use humhub\modules\user\models\fieldtype\CheckboxList;
use humhub\modules\user\models\fieldtype\Text;
use humhub\modules\user\models\fieldtype\TextArea;
use tests\codeception\_pages\AccountSettingsPage;
use user\AcceptanceTester;

class ProfileCest
{
    /**
     * @skip
     */
    public function testSaveProfile(AcceptanceTester $I): void
    {
        $I->wantTo('ensure that saving the account works');

        $I->amGoingTo('save access my account settings');
        $I->amUser();
        $I->clickAccountDropDown();
        $I->click('My Settings');
        $I->expectTo('see the profile edit form');

        $I->waitForElementVisible('#profile-firstname', 20);
        // $I->seeElement();

        $I->amGoingTo('fill only my firstname');
        $I->fillField('#profile-firstname', 'MyFirstName');
        $I->fillField('#profile-lastname', '');

        $I->scrollToBottom();
        $I->click('save');
        $I->wait(5);
        $I->expectTo('see an error');
        $I->see('Last name cannot be blank.');

        $I->amGoingTo('fill all required fields plus birthday and hide year field');
        $I->fillField('#profile-lastname', 'MyLastName');
        $I->click('label[for="profile-birthday_hide_year"]'); // Hide year in profile
        $I->fillField('#profile-birthday', 'Apr 16, 1987');

        $I->scrollToTop();

        $I->click('Communication');
        $I->wait(1);
        $I->fillField('#profile-phone_private', '089733333');
        $I->click('Social bookmarks');
        $I->wait(1);
        $I->fillField('#profile-url', 'http://www.asdf.de');
        $I->scrollToBottom();
        $I->click('save');
        $I->wait(1);

        $I->expectTo('see no errors after saving');

        $I->dontSeeElement('.is-invalid');

        $I->amGoingTo('access my profiles about page');
        $profile = $I->amOnProfile();
        $profile->clickAbout();

        $I->expectTo('see all my saved values and my birthday without year');
        $I->see('MyFirstName');
        $I->see('MyLastName');
        $I->dontSee('April 16, 1987');
        $I->see('16. April');
        $I->seeLink('Communication');
    }

    public function testViewAboutPage(AcceptanceTester $I): void
    {
        $I->wantTo('ensure that my profile works as expected.');

        $I->amUser2();
        $I->amOnPage('/u/user1/user/profile/home');

        $I->expectTo('see the profile of User2');
        $I->see('Follow');
        $I->see('Stream');
        $I->see('About');

        $I->click('About');
        $I->wait(1);
        $I->see('Peter');
        $I->see('Tester');

        $accountSettings = AccountSettingsPage::openBy($I);
        $accountSettings->clickPermissions();
        $I->selectOption('select[data-attribute0*=ViewAboutPage]', 'Deny');

        $I->amUser1(true);
        $I->amOnPage('/u/user2/user/profile/home');
        $I->dontSee('About');
    }

    public function testHomePageUrl(AcceptanceTester $I): void
    {
        $I->wantTo('ensure that my profile home page URL alias routed as expected.');

        $I->amUser2();
        $I->amOnPage('/u/user2/user/profile/home');

        $I->waitForText('Stream');
        $I->click('Stream');
        $I->waitForText('Profile menu');
        $I->see('Sara Tester');
        $I->see('Stream');

        $I->expectTo('see the alias of profile home page URL');
        $I->seeCurrentUrlEquals('/u/user2/home');
    }

    public function testAboutPageUrl(AcceptanceTester $I): void
    {
        $I->wantTo('ensure that my profile about page URL alias routed as expected.');

        $I->amUser2();
        $I->amOnPage('/u/user2/user/profile/home');

        $I->waitForText('About');
        $I->click('About');
        $I->waitForText('Profile menu');
        $I->see('Sara Tester');
        $I->see('About');

        $I->expectTo('see the alias of profile about page URL');
        $I->seeCurrentUrlEquals('/u/user2/about');
    }

    public function testProfileSettings(AcceptanceTester $I): void
    {
        $I->wantTo('ensure that profile settings are displayed correctly.');

        $I->amAdmin();

        $I->amGoingTo('create a category for profile fields');
        $I->amOnPage('/admin/user-profile/edit-category');
        $I->waitForText('Create new profile category');
        $I->fillField('#profilefieldcategory-title', $category = 'Test fields');
        $I->click('Save');

        $I->amGoingTo('create profile fields');
        $I->createProfileField('Test text field', Text::class);
        $I->createProfileField('Test checkbox field', Checkbox::class, ['visible' => true]);
        $I->createProfileField('Test textarea field', TextArea::class, ['visible' => true, 'editable' => true]);
        $I->createProfileField('Test checkboxlist field', CheckboxList::class, [
            'visible' => true,
            'checkboxlist-options' => 'First option => First option' . "\r\n"
                . 'Second option => Second option' . "\r\n"
                . 'Third option => Third option',
        ]);

        $I->amGoingTo('test profile fields visibility by user');
        $I->amUser1(true);
        $I->amOnRoute(['/user/account/edit']);
        $I->waitForText($category);
        $I->click($category);
        $I->waitForText('Test checkbox field');
        $I->seeElement('#profile-test_checkbox_field:disabled');
        $I->dontSee('Test text field');
        $I->see('Test textarea field');
        $I->seeElement('#profile-test_textarea_field:not(:disabled)');
        $I->fillField('#profile-test_textarea_field', 'Test textarea value');
        $I->see('Test checkboxlist field');
        $I->seeElement('#profile-test_checkboxlist_field input[type=checkbox]:disabled');
        $I->click('Save profile');
        $I->seeSuccess();
        $I->amOnUser1Profile();
        $I->waitForText('About');
        $I->click('About');
        $I->waitForText($category);
        $I->click($category);
        $I->waitForText('Test textarea field');
        $I->see('Test textarea value');
        $I->dontSee('Test text field');
        $I->dontSee('Test checkbox field');
        $I->dontSee('Test checkboxlist field');

        $I->amGoingTo('test profile fields visibility in administration');
        $I->amAdmin(true);
        $I->amOnRoute(['/admin/user/edit', 'id' => 2, 'tab' => 'profile']);
        $I->waitForText($category);
        $I->click(['xpath' => "//label[normalize-space(.)='" . $category . "']"]);
        // Until the group has opened: while it slides open (`.collapsing`), its last fields are still cut off
        $I->waitForElementVisible('fieldset.collapse.show #profile-test_checkboxlist_field', 10);
        $I->waitForText('Test text field');
        $I->seeElement('#profile-test_text_field:not(:disabled)');
        $I->see('Test checkbox field');
        $I->seeElement('#profile-test_checkbox_field:not(:disabled)');
        $I->see('Test textarea field');
        $I->seeElement('#profile-test_textarea_field:not(:disabled)');
        $I->see('Test checkboxlist field');
        $I->seeElement('#profile-test_checkboxlist_field input[type=checkbox]:not(:disabled)');

        $I->amGoingTo('remove the test profile fields');
        $I->amOnPage('/admin/user-profile');
        for ($i = 0; $i < 4; $i++) {
            $I->waitForText('Profiles', 10, '.content-card .card-title');
            $I->click($category);
            $I->wait(1);
            $I->jsClick('.tab-pane.active tr[data-key=0] td:last-child a');
            $I->waitForText('Edit profile field');
            $I->scrollToBottom();
            $I->wait(1);
            $I->click('Delete');
            $I->waitForText('Confirm');
            $I->click('Confirm');
            $I->seeSuccess('Deleted');
        }
    }
}
