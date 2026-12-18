<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace content\functional;

use content\FunctionalTester;
use humhub\modules\space\models\Space;

class SearchSpaceFilterCest
{
    public function testSpaceFilterShowsOnlyVisibleSpaces(FunctionalTester $I): void
    {
        $I->wantTo('ensure the space filter of the content search shows only spaces I may see');

        // Space 5 is private: User1 is a member, User2 is not
        $space = Space::findOne(['id' => 5]);

        $I->amUser1();
        $I->amOnRoute('/content/search', ['space' => [$space->guid]]);
        $I->seeResponseCodeIs(200);
        $I->seeElement('option', ['value' => $space->guid]);

        $I->amUser2(true);
        $I->amOnRoute('/content/search', ['space' => [$space->guid]]);
        $I->seeResponseCodeIs(200);
        $I->dontSeeElement('option', ['value' => $space->guid]);
        $I->dontSeeInSource($space->name);
    }
}
