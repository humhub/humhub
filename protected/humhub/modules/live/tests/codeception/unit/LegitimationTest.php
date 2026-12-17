<?php

declare(strict_types=1);

namespace tests\codeception\unit\modules\live;

use humhub\modules\content\models\Content;
use humhub\modules\friendship\models\Friendship;
use humhub\modules\live\Module;
use humhub\modules\space\models\Membership;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\Follow;
use humhub\modules\user\models\User;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;

class LegitimationTest extends HumHubDbTestCase
{
    public function _before(): void
    {
        Follow::deleteAll();
        Friendship::deleteAll();
        Membership::deleteAll();
        $this->enableFriendships(true);
        parent::_before();
    }

    public function testOwnProfileOwner(): void
    {
        /** @var $module Module */
        $module = Yii::$app->getModule('live');
        $user = User::findOne(['id' => 1]);
        $legitimations = $module->getLegitimateContentContainerIds($user, false);

        static::assertCount(1, $legitimations[Content::VISIBILITY_OWNER]);
        static::assertCount(0, $legitimations[Content::VISIBILITY_PRIVATE]);
        static::assertCount(0, $legitimations[Content::VISIBILITY_PUBLIC]);
        static::assertEquals($user->contentcontainer_id, $legitimations[Content::VISIBILITY_OWNER][0]);
    }

    public function testSpaceMemberCanSeePrivateContent(): void
    {
        /** @var $module Module */
        $module = Yii::$app->getModule('live');
        $user = User::findOne(['id' => 1]);
        $space1 = Space::findOne(['id' => 1]);

        static::assertTrue($space1->addMember($user->id));
        static::assertInstanceOf(Membership::class, Membership::findOne(['user_id' => 1, 'space_id' => 1]));

        $legitimations = $module->getLegitimateContentContainerIds($user, false);

        static::assertCount(1, $legitimations[Content::VISIBILITY_OWNER]);
        static::assertCount(0, $legitimations[Content::VISIBILITY_PUBLIC]);
        static::assertCount(1, $legitimations[Content::VISIBILITY_PRIVATE]);
        static::assertEquals($space1->contentcontainer_id, $legitimations[Content::VISIBILITY_PRIVATE][0]);
        static::assertEquals($user->contentcontainer_id, $legitimations[Content::VISIBILITY_OWNER][0]);
    }

    public function testInvitedUserCannotSeePrivateContent(): void
    {
        /** @var $module Module */
        $module = Yii::$app->getModule('live');
        $user = User::findOne(['id' => 1]);
        $space1 = Space::findOne(['id' => 1]);

        $space1->inviteMember($user->id, 2, false);
        static::assertEquals(
            Membership::STATUS_INVITED,
            Membership::findOne(['user_id' => 1, 'space_id' => 1])->status,
        );

        $legitimations = $module->getLegitimateContentContainerIds($user, false);

        static::assertCount(1, $legitimations[Content::VISIBILITY_OWNER]);
        static::assertCount(0, $legitimations[Content::VISIBILITY_PRIVATE]);
        static::assertCount(0, $legitimations[Content::VISIBILITY_PUBLIC]);
    }

    public function testApplicantCannotSeePrivateContent(): void
    {
        /** @var $module Module */
        $module = Yii::$app->getModule('live');
        $user = User::findOne(['id' => 1]);
        $space1 = Space::findOne(['id' => 1]);

        $space1->requestMembership($user->id);
        static::assertEquals(
            Membership::STATUS_APPLICANT,
            Membership::findOne(['user_id' => 1, 'space_id' => 1])->status,
        );

        $legitimations = $module->getLegitimateContentContainerIds($user, false);

        static::assertCount(1, $legitimations[Content::VISIBILITY_OWNER]);
        static::assertCount(0, $legitimations[Content::VISIBILITY_PRIVATE]);
        static::assertCount(0, $legitimations[Content::VISIBILITY_PUBLIC]);
    }

    public function testFriendUserCanSeePrivateContent(): void
    {
        /** @var $module Module */
        $module = Yii::$app->getModule('live');
        $user1 = User::findOne(['id' => 1]);
        $user2 = User::findOne(['id' => 2]);

        static::assertTrue(Friendship::add($user1, $user2));
        static::assertTrue(Friendship::add($user2, $user1));

        $legitimations = $module->getLegitimateContentContainerIds($user1, false);

        static::assertCount(1, $legitimations[Content::VISIBILITY_OWNER]);
        static::assertCount(1, $legitimations[Content::VISIBILITY_PUBLIC]);
        static::assertCount(1, $legitimations[Content::VISIBILITY_PRIVATE]);
        static::assertEquals($user2->contentcontainer_id, $legitimations[Content::VISIBILITY_PRIVATE][0]);
        static::assertEquals($user1->contentcontainer_id, $legitimations[Content::VISIBILITY_OWNER][0]);
    }

    public function testFollowingUserCanSeePublicProfileContent(): void
    {
        /** @var $module Module */
        $module = Yii::$app->getModule('live');
        $user1 = User::findOne(['id' => 1]);
        $user2 = User::findOne(['id' => 2]);

        $user2->follow($user1);

        $legitimations = $module->getLegitimateContentContainerIds($user1, false);

        static::assertCount(1, $legitimations[Content::VISIBILITY_OWNER]);
        static::assertCount(0, $legitimations[Content::VISIBILITY_PRIVATE]);
        static::assertCount(1, $legitimations[Content::VISIBILITY_PUBLIC]);
        static::assertEquals($user2->contentcontainer_id, $legitimations[Content::VISIBILITY_PUBLIC][0]);
        static::assertEquals($user1->contentcontainer_id, $legitimations[Content::VISIBILITY_OWNER][0]);
    }

    public function testFollowingUserCanSeePublicSpaceContent(): void
    {
        /** @var $module Module */
        $module = Yii::$app->getModule('live');
        $user1 = User::findOne(['id' => 1]);
        $space1 = Space::findOne(['id' => 1]);

        $space1->follow($user1);

        $legitimations = $module->getLegitimateContentContainerIds($user1, false);

        static::assertCount(1, $legitimations[Content::VISIBILITY_OWNER]);
        static::assertCount(0, $legitimations[Content::VISIBILITY_PRIVATE]);
        static::assertCount(1, $legitimations[Content::VISIBILITY_PUBLIC]);
        static::assertEquals($space1->contentcontainer_id, $legitimations[Content::VISIBILITY_PUBLIC][0]);
        static::assertEquals($user1->contentcontainer_id, $legitimations[Content::VISIBILITY_OWNER][0]);
    }

}
