<?php

namespace tests\codeception\unit\models;

use humhub\modules\user\models\Profile;
use humhub\modules\user\models\ProfileField;
use humhub\modules\user\models\ProfileFieldCategory;
use humhub\modules\user\models\User;
use humhub\modules\user\models\UserFilter;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;

class UserFilterTest extends HumHubDbTestCase
{
    public function testReturnInstanceForUser(): void
    {
        $user = UserFilter::findOne(['username' => 'Admin']);
        $user2 = UserFilter::findOne(['username' => 'User1']);
        Yii::$app->user->setIdentity($user);
        $this->assertEquals($user, UserFilter::forUser());
        $this->assertEquals($user2, UserFilter::forUser($user2));
    }

    public function testFilterByPermission(): void
    {
        $users = User::find()->all();

        $this->assertIsArray(UserFilter::filterByPermission($users, null));
        $this->assertCount(count($users), UserFilter::filterByPermission($users, null));
    }

    public function testReturnFilteredUsers(): void
    {
        $users = UserFilter::filter(User::find(), 'Admin', 5);

        $this->assertCount(2, $users);
        $this->assertEquals('Admin', $users[0]->username);
    }

}
