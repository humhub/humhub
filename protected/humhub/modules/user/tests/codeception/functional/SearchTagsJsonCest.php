<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace user\functional;

use PHPUnit\Framework\Assert;
use user\FunctionalTester;
use yii\helpers\Url;

class SearchTagsJsonCest
{
    public function testKeywordIsNotReturnedAsMarkup(FunctionalTester $I): void
    {
        $I->wantTo('ensure that a json response does not contain user input as html tags');

        $I->amUser1();

        $keyword = '<script src="https://example.com/x.js"></script>';
        $I->sendAjaxGetRequest(Url::to(['/user/account/search-tags-json', 'keyword' => $keyword]));
        $I->seeResponseCodeIs(200);
        $I->dontSeeInSource('<script');

        $result = json_decode($I->grabPageSource(), true);
        Assert::assertSame($keyword, $result[0]['text']);
    }
}
