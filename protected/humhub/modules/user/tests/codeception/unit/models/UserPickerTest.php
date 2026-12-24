<?php

declare(strict_types=1);

namespace tests\codeception\unit\models;

use humhub\modules\user\models\User;
use humhub\modules\user\models\UserPicker;
use tests\codeception\_support\HumHubDbTestCase;

class UserPickerTest extends HumHubDbTestCase
{
    public function testReturnFilteredUsers(): void
    {
        $this->becomeUser('User2');

        $users = UserPicker::filter(['maxResult' => 3, 'keyword' => 'Admin']);
        $this->assertCount(2, $users);
        $this->assertEquals('Admin Tester', $users[0]['text']);

        $users = UserPicker::filter(['maxResult' => 3, 'keyword' => 'Admin', 'fillUser' => true]);
        $this->assertCount(2, $users);
    }

    public function testGuestOnlyFindsUsersVisibleForAll(): void
    {
        $this->logout();
        $user = User::findOne(['username' => 'User2']);

        $user->updateAttributes(['visibility' => User::VISIBILITY_REGISTERED_ONLY]);
        $this->assertCount(0, UserPicker::filter(['keyword' => 'User2', 'fillUser' => true]));

        $user->updateAttributes(['visibility' => User::VISIBILITY_ALL]);
        $this->assertCount(1, UserPicker::filter(['keyword' => 'User2', 'fillUser' => true]));
    }

    public function testInvisibleUsersAreNotFound(): void
    {
        $this->becomeUser('User1');
        User::findOne(['username' => 'User2'])->updateAttributes(['visibility' => User::VISIBILITY_HIDDEN]);

        $this->assertCount(0, UserPicker::filter(['keyword' => 'User2', 'fillUser' => true]));
    }

    public function testSuppliedFillQueryFindsOnlyActiveUsers(): void
    {
        $this->becomeUser('Admin');

        $users = UserPicker::filter([
            'query' => User::find()->where(['username' => 'Admin']),
            'keyword' => 'Unapproved',
            'fillQuery' => User::find(),
        ]);
        $this->assertCount(0, $users);

        $users = UserPicker::filter([
            'query' => User::find()->where(['username' => 'Admin']),
            'keyword' => 'User3',
            'fillQuery' => User::find(),
        ]);
        $this->assertEquals(['User3'], array_map(fn(array $user) => User::findOne(['id' => $user['id']])->username, $users));
    }

}
