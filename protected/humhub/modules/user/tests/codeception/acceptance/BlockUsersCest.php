<?php

namespace user\acceptance;

use user\AcceptanceTester;

class BlockUsersCest
{
    public function testBlockUsers(AcceptanceTester $I): void
    {
        $I->wantTo('test users blocking');

        $I->amGoingTo('check the users blocking is enabled in system by default');
        $I->amUser2();
        $this->isUsersBlockingEnabled($I);

        $I->amGoingTo('block some users for the current user "Sara Tester"');
        $I->selectUserFromPicker('#privacysettings-blockedusers', 'Peter Tester');
        $I->selectUserFromPicker('#privacysettings-blockedusers', 'Sara Tester');
        $I->selectUserFromPicker('#privacysettings-blockedusers', 'Andreas Tester');
        $I->click('Save');
        $I->seeSuccess('Saved');
        $I->see('Peter Tester', '.field-privacysettings-blockedusers');
        $I->dontSee('Sara Tester', '.field-privacysettings-blockedusers');
        $I->see('Andreas Tester', '.field-privacysettings-blockedusers');

        $I->amGoingTo('check the current user "Peter Tester" is blocked for the user "Sara Tester"');
        $I->amUser1(true);
        $I->amOnUser2Profile();
        $I->see('You are blocked for this page!');

        $I->amGoingTo('enable the users blocking');
        $I->amAdmin(true);
        $this->disableUsersBlocking($I);

        $I->amUser1(true);
        $this->isUsersBlockingDisabled($I);
        $I->amGoingTo('be sure the user "Sara Tester" is viewable for the user "Peter Tester"');
        $I->amOnUser2Profile();
        $I->see('Sara Tester');
    }

    private function disableUsersBlocking(AcceptanceTester $I): void
    {
        $I->amOnPage('/admin/authentication');
        $I->click('[for="authenticationsettingsform-blockusers"]');
        $I->scrollToBottom();
        $I->wait(1);
        $I->click('Save');
    }

    private function isUsersBlockingDisabled(AcceptanceTester $I): void
    {
        $I->amOnPage('/user/security/privacy');
        $I->dontSee('Blocked users');
    }

    private function isUsersBlockingEnabled(AcceptanceTester $I): void
    {
        $I->amOnPage('/user/security/privacy');
        $I->see('Blocked users');
    }

}
