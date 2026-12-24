<?php

namespace admin\functional;

use admin\FunctionalTester;

class PostOnlyActionsCest
{
    public function testClearCacheRequiresPost(FunctionalTester $I): void
    {
        $I->wantTo('ensure that the caches are only flushed by a POST request');

        $I->amAdmin();
        $I->amOnRoute('/admin/setting/clear-cache');
        $I->seeResponseCodeIs(405);

        $I->amOnRoute('/admin/setting/basic');
        $I->seeElement('form[action*="clear-cache"][method="post"]');
    }

    public function testDatabaseMigrationRequiresPost(FunctionalTester $I): void
    {
        $I->wantTo('ensure that the database migration only runs on a POST request');

        $I->amAdmin();
        $I->amOnRoute('/admin/information/database', ['migrate' => 1]);
        $I->seeResponseCodeIs(405);

        $I->amOnRoute('/admin/information/database');
        $I->seeResponseCodeIs(200);
    }

    public function testMailServerTestRequiresPost(FunctionalTester $I): void
    {
        $I->wantTo('ensure that the test e-mail is only sent by a POST request');

        $I->amAdmin();
        $I->amOnRoute('/admin/setting/mailing-server-test');
        $I->seeResponseCodeIs(405);
        $I->assertMailSent(0);

        // "Save & Test" still saves the settings and then sends the test e-mail with them
        $I->amOnRoute('/admin/setting/mailing-server');
        $I->fillField('MailingSettingsForm[systemEmailName]', 'Saved Network Name');
        $I->click('Save & Test');
        $I->seeResponseCodeIs(200);
        $I->seeInCurrentUrl('mailing-server');
        $I->dontSeeInCurrentUrl('mailing-server-test');
        $I->assertMailSent(1);
        $I->assertEqualsLastEmailSubject('Test message');
        $I->seeInField('MailingSettingsForm[systemEmailName]', 'Saved Network Name');
    }
}
