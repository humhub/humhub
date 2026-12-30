<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2020 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 *
 */

namespace tests\codeception\unit\modules\content;

use humhub\modules\admin\permissions\ManageSpaces;
use humhub\modules\content\models\ContentContainerBlockedUsers;
use humhub\modules\content\permissions\ManageContent;
use humhub\modules\space\permissions\InviteUsers;
use humhub\modules\user\models\User;
use tests\codeception\_support\HumHubDbTestCase;
use humhub\modules\space\models\Space;
use Yii;

class ContentContainerActiveRecordTest extends HumHubDbTestCase
{
    public function testUserIsNotASpace(): void
    {
        $user = User::findOne(['id' => 1]);
        $space = Space::findOne(['id' => 2]);

        $this->assertFalse($user->is($space));
    }

    public function testSpaceIsSameSpace(): void
    {
        $space = Space::findOne(['id' => 1]);
        $space1 = Space::findOne(['id' => 1]);

        $this->assertTrue($space->is($space1));
    }

    public function testUserIsNotAnotherUser(): void
    {
        $user = User::findOne(['id' => 1]);
        $user2 = User::findOne(['id' => 2]);

        $this->assertFalse($user->is($user2));
    }

    public function testUserIsSameUser(): void
    {
        $user = User::findOne(['id' => 1]);
        $user1 = User::findOne(['id' => 1]);

        $this->assertTrue($user->is($user1));
    }

    public function testGuestISNotUser(): void
    {
        $user = User::findOne(['id' => 1]);

        $this->assertFalse($user->is(Yii::$app->user->getIdentity()));
    }

    public function testNullISNotUser(): void
    {
        $space = Space::findOne(['id' => 1]);

        $this->assertFalse($space->is(null));
    }

    public function testUsersWhoCanManageAllSpacesAreNotBlocked(): void
    {
        $this->becomeUser('Admin');
        $space = Space::findOne(['id' => 2]);
        $user2 = User::findOne(['username' => 'User2']);
        $systemAdmin = User::findOne(['username' => 'AdminNotMember']);

        ContentContainerBlockedUsers::updateByContainer($space, [$user2->guid, $systemAdmin->guid]);

        try {
            $this->assertTrue($space->isBlockedForUser($user2));
            $this->assertFalse($space->isBlockedForUser($systemAdmin), 'A System Administrator cannot be blocked');
            $this->assertNotContains($systemAdmin->id, array_map('intval', $space->getBlockedUserIds()));

            // A block set before the user could manage all Spaces does not apply
            self::setGroupPermission(3, new ManageSpaces());
            $this->assertFalse($space->isBlockedForUser($user2));

            $blockedUser = new ContentContainerBlockedUsers(['contentcontainer_id' => $space->contentcontainer_id, 'user_id' => $user2->id]);
            $this->assertFalse($blockedUser->validate());
        } finally {
            // This suite runs without a transaction, and the blocked users have no fixture
            ContentContainerBlockedUsers::deleteByContainer($space);
        }
    }

    public function testPermissionManagerFollowsTheIdentity(): void
    {
        // User2 is a member of Space 1, User3 is not
        $space = Space::findOne(['id' => 1]);

        $this->becomeUser('User2');
        $this->assertTrue($space->can(InviteUsers::class));

        $this->becomeUser('User3');
        $this->assertFalse($space->can(InviteUsers::class), 'not the result of the previous identity');

        $this->becomeUser('User2');
        $this->assertTrue($space->can(InviteUsers::class));

        Yii::$app->user->logout();
        $this->assertFalse($space->can(InviteUsers::class));
    }

    public function testProfilePermissionManagerFollowsTheIdentity(): void
    {
        // Managing the content of a profile is the profile owner's
        $profile = User::findOne(['username' => 'User1']);

        $this->becomeUser('User1');
        $this->assertTrue($profile->can(ManageContent::class));

        $this->becomeUser('User2');
        $this->assertFalse($profile->can(ManageContent::class), 'not the result of the previous identity');

        Yii::$app->user->logout();
        $this->assertFalse($profile->can(ManageContent::class));
    }
}
