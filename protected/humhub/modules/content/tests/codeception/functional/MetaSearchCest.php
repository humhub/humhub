<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace content\functional;

use content\FunctionalTester;
use humhub\modules\space\search\SpaceSearchProvider;
use humhub\tests\codeception\_support\AutoloadProbe;
use PHPUnit\Framework\Assert;
use yii\helpers\Url;

class MetaSearchCest
{
    public function testSearchWithOfferedProvider(FunctionalTester $I): void
    {
        $I->wantTo('search with a provider the search menu offers');

        $I->amUser1();
        $I->sendAjaxPostRequest(Url::to(['/meta-search/index']), [
            'provider' => SpaceSearchProvider::class,
            'route' => '/space/spaces',
            'keyword' => 'Space',
        ]);
        $I->seeResponseCodeIs(200);
        $I->seeElement('.search-provider');
    }

    public function testDenyProviderNotOffered(FunctionalTester $I): void
    {
        $I->wantTo('ensure a class name which is no offered search provider is never loaded');

        // ::class does not load the class, so it must still be unknown after the request
        $class = AutoloadProbe::class;
        Assert::assertFalse(class_exists($class, false), 'Precondition: the class is not loaded yet');

        $I->amUser1();
        $I->sendAjaxPostRequest(Url::to(['/meta-search/index']), [
            'provider' => $class,
            'route' => '/space/spaces',
            'keyword' => 'Space',
        ]);
        $I->seeResponseCodeIs(400);
        Assert::assertFalse(class_exists($class, false), 'The posted class name was loaded');
    }
}
