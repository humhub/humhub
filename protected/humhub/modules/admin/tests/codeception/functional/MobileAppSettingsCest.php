<?php

namespace admin\functional;

use admin\FunctionalTester;

class MobileAppSettingsCest
{
    public function testDebugPageIsRemoved(FunctionalTester $I): void
    {
        $I->wantTo('ensure that the mobile app settings have no debug page');

        $I->amAdmin();
        $I->amOnRoute('/admin/setting/mobile-app');
        $I->seeResponseCodeIs(200);
        $I->dontSeeElement('[data-action-click-url*="mobile-app-debug"]');
        $I->dontSee('Debug', 'form');

        $I->amOnRoute('/admin/setting/mobile-app-debug');
        $I->seeResponseCodeIs(404);
    }
}
