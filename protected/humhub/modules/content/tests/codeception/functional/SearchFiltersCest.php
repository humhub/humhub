<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2027 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace content\functional;

use content\FunctionalTester;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use yii\helpers\Url;

class SearchFiltersCest
{
    public function testFiltersAreFilledFromUrl(FunctionalTester $I)
    {
        $I->wantTo('keep the filters when the search page is opened by its URL');

        $space = Space::findOne(['id' => 3]);
        $author = User::findOne(['id' => 2]);

        $I->amUser1();

        foreach (['contentContainer', 'space'] as $param) {
            $I->amOnPage(Url::to(['/content/search', 'keyword' => 'Test', 'author' => [$author->guid], $param => [$space->guid]]));
            $I->seeInField('.form-search input[name=keyword]', 'Test');
            $I->seeElement('select[name="author[]"] option[selected][value="' . $author->guid . '"]');
            $I->seeElement('select[name="contentContainer[]"] option[selected][value="' . $space->guid . '"]');
        }
    }
}
