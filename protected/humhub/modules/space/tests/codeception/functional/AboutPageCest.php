<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace space\functional;

use humhub\modules\space\models\Space;
use space\FunctionalTester;

class AboutPageCest
{
    public function testHideFollowers(FunctionalTester $I): void
    {
        $I->wantTo('ensure the About page does not list the followers of a space that hides them');

        // Admin follows Space 2, User3 is not a member of it
        $I->amUser3();
        $I->amOnSpace2('/space/space/about');
        $I->seeResponseCodeIs(200);
        $I->seeElement('#space-follower-panel');

        Space::findOne(['id' => 2])->getSettings()->set('hideFollowers', true);

        $I->amOnSpace2('/space/space/follower-list');
        $I->seeResponseCodeIs(403);

        $I->amOnSpace2('/space/space/about');
        $I->seeResponseCodeIs(200);
        $I->dontSeeElement('#space-follower-panel');
    }
}
