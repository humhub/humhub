<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2027 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace like\functional;

use humhub\models\RecordMap;
use humhub\modules\like\models\Like;
use humhub\modules\post\models\Post;
use humhub\modules\user\models\User;
use like\FunctionalTester;
use PHPUnit\Framework\Assert;
use Yii;

class UserListCest
{
    public function testUserListHidesUsersWithHiddenProfile(FunctionalTester $I)
    {
        $I->wantTo('ensure the list of users who like a post only shows users I may see');

        $viewer = User::findOne(['username' => 'User1']);
        $post = null;
        foreach (Post::find()->all() as $candidate) {
            if ($candidate->content->canView($viewer)) {
                $post = $candidate;
                break;
            }
        }
        Assert::assertNotNull($post);
        $hiddenUser = User::findOne(['username' => 'User2']);
        $visibleUser = User::findOne(['username' => 'User3']);
        foreach ([$hiddenUser, $visibleUser] as $user) {
            Yii::$app->db->createCommand()->insert(Like::tableName(), [
                'content_id' => $post->content->id,
                'content_addon_record_id' => null,
                'created_at' => date('Y-m-d H:i:s'),
                'created_by' => $user->id,
            ])->execute();
        }
        $hiddenUser->updateAttributes(['visibility' => User::VISIBILITY_HIDDEN]);

        $I->amUser1();
        $I->amOnRoute('/like/like/user-list', ['recordId' => RecordMap::getId($post)]);
        $I->seeResponseCodeIs(200);
        $I->see($visibleUser->displayName);
        $I->dontSee($hiddenUser->displayName);
    }
}
