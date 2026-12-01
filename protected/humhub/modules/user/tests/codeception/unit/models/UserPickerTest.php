<?php

namespace tests\codeception\unit\models;

use humhub\modules\user\models\User;
use humhub\modules\user\models\UserPicker;
use tests\codeception\_support\HumHubDbTestCase;

class UserPickerTest extends HumHubDbTestCase
{
    public function testReturnFilteredUsers()
    {
        $this->becomeUser('User2');

        $users = UserPicker::filter(['maxResult' => 3, 'keyword' => 'Admin']);
        $this->assertEquals(2, count($users));
        $this->assertEquals('Admin Tester', $users[0]['text']);

        $users = UserPicker::filter(['maxResult' => 3, 'keyword' => 'Admin', 'fillUser' => true]);
        $this->assertEquals(2, count($users));
    }

    public function testGuestOnlyFindsUsersVisibleForAll()
    {
        $this->logout();
        $user = User::findOne(['username' => 'User2']);

        $user->updateAttributes(['visibility' => User::VISIBILITY_REGISTERED_ONLY]);
        $this->assertCount(0, UserPicker::filter(['keyword' => 'User2', 'fillUser' => true]));

        $user->updateAttributes(['visibility' => User::VISIBILITY_ALL]);
        $this->assertCount(1, UserPicker::filter(['keyword' => 'User2', 'fillUser' => true]));
    }

    public function testInvisibleUsersAreNotFound()
    {
        $this->becomeUser('User1');
        User::findOne(['username' => 'User2'])->updateAttributes(['visibility' => User::VISIBILITY_HIDDEN]);

        $this->assertCount(0, UserPicker::filter(['keyword' => 'User2', 'fillUser' => true]));
    }

}
