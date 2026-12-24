<?php

namespace tour\functional;

use humhub\modules\content\models\ContentContainerSetting;
use humhub\modules\user\models\User;
use tour\FunctionalTester;
use yii\helpers\Url;

class HidePanelCest
{
    public function testHidePanelRequiresPost(FunctionalTester $I): void
    {
        $I->wantTo('ensure that the tour panel is only hidden by a POST request');

        $I->amUser1();
        $setting = [
            'module_id' => 'tour',
            'contentcontainer_id' => User::findOne(['username' => 'User1'])->contentcontainer_id,
            'name' => 'hideTourPanel',
        ];

        $I->amOnRoute('/tour/tour/hide-panel');
        $I->seeResponseCodeIs(405);
        $I->dontSeeRecord(ContentContainerSetting::class, $setting);

        $I->sendAjaxPostRequest(Url::toRoute(['/tour/tour/hide-panel', 'ajax' => 1]));
        $I->seeResponseCodeIs(200);
        $I->seeRecord(ContentContainerSetting::class, $setting + ['value' => '1']);
    }
}
