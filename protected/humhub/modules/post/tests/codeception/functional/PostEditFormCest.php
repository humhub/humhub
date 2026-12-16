<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace post\functional;

use humhub\modules\space\models\Space;
use post\FunctionalTester;
use yii\helpers\Url;

class PostEditFormCest
{
    public function testEditFormSearchesTheMembersOfTheSpace(FunctionalTester $I): void
    {
        $I->wantTo('see that the post edit form suggests the members of the Space, as the create form does');
        $I->amUser2();

        // Post 9 was written by User2 in Space 1, of which User2 is a member
        $I->amOnRoute('/post/post/edit', ['id' => 9, 'cguid' => Space::findOne(['id' => 1])->guid]);

        $I->seeElement('[data-mentioning-url="' . Url::to(['/user/mentioning/space', 'id' => 1]) . '"]');
    }
}
