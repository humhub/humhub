<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2027 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace admin\functional;

use admin\FunctionalTester;
use humhub\modules\user\models\User;
use yii\helpers\Url;

class UserStatusCest
{
    public function testDisableAndEnableUserWithInvalidAttributes(FunctionalTester $I)
    {
        $I->wantTo('disable and enable a user whose stored attributes are not valid anymore');

        User::updateAll(['language' => 'xx'], ['id' => 2]);

        $I->amAdmin();
        $I->stopFollowingRedirects();
        $I->sendAjaxPostRequest(Url::to(['/admin/user/disable', 'id' => 2]));
        $I->seeRecord(User::class, ['id' => 2, 'status' => User::STATUS_DEACTIVATED]);

        $I->sendAjaxPostRequest(Url::to(['/admin/user/enable', 'id' => 2]));
        $I->seeRecord(User::class, ['id' => 2, 'status' => User::STATUS_ENABLED]);
    }
}
