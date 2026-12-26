<?php

declare(strict_types=1);

namespace modules\user\tests\codeception\unit\stream;

use humhub\modules\content\models\Content;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use humhub\modules\user\tests\codeception\_support\ProfileStreamTest;
use yii\base\Exception;

class ProfileStreamIncludeContributionsTest extends ProfileStreamTest
{
    /**
     * Make sure profile owner sees public space contributions
     * @throws Exception
     */
    public function testProfileOwnerSeesPublicSpacePost(): void
    {
        $post = $this->createPost(Space::findOne(2), Content::VISIBILITY_PUBLIC);
        $result = $this->createQuery(true)->all();

        $this->assertCount(1, $result);
        $this->assertEquals($post->content->id, $result[0]->id);
    }

    /**
     * Make sure profile owner does not see public space contributions if contribution filter not active
     * @throws Exception
     */
    public function testProfileOwnerDoesNotSeePublicSpacePostWithoutContributionsFilter(): void
    {
        $this->createPost(Space::findOne(2), Content::VISIBILITY_PUBLIC);
        $this->assertEmpty($this->createQuery(false)->all());
    }

    /**
     * Make sure profile owner sees private space contributions
     * @throws Exception
     */
    public function testProfileOwnerSeesPrivateSpacePost(): void
    {
        $post = $this->createPost(Space::findOne(2), Content::VISIBILITY_PRIVATE);
        $result = $this->createQuery(true)->all();

        $this->assertCount(1, $result);
        $this->assertEquals($post->content->id, $result[0]->id);
    }

    /**
     * Make sure profile owner does not see private space contributions if contribution filter not active
     * @throws Exception
     */
    public function testProfileOwnerDoesNotSeePrivateSpacePostWithoutContributionsFilter(): void
    {
        $this->createPost(Space::findOne(2), Content::VISIBILITY_PRIVATE);
        $this->assertEmpty($this->createQuery(false)->all());
    }

    /**
     * Make sure user sees private contributions of member spaces in another profile stream
     *
     * @throws Exception
     */
    public function testUserDoesNotSeePrivateSpacePostAsNonMember(): void
    {
        $this->createPost(Space::findOne(2), Content::VISIBILITY_PRIVATE);

        // User2 is not member of space2
        $this->becomeUser('User2');

        $this->assertEmpty($this->createQuery(true)->all());
    }

    /**
     * Make sure user does not see private contributions of non member spaces in another profile stream
     *
     * @throws Exception
     */
    public function testUserSeesPrivateSpacePostAsMember(): void
    {
        $post = $this->createPost(Space::findOne(3), Content::VISIBILITY_PRIVATE);

        // User2 is not member of space3
        $this->becomeUser('User2');

        $result = $this->createQuery(true)->all();
        $this->assertCount(1, $result);
        $this->assertEquals($post->content->id, $result[0]->id);
    }

    /**
     * Make sure user sees public contributions of member spaces in another profile stream
     *
     * @throws Exception
     */
    public function testUserSeesPublicSpacePostAsNonMember(): void
    {
        $post = $this->createPost(Space::findOne(2), Content::VISIBILITY_PUBLIC);

        // User2 is not member of space2
        $this->becomeUser('User2');

        $result = $this->createQuery(true)->all();
        $this->assertCount(1, $result);
        $this->assertEquals($post->content->id, $result[0]->id);
    }

    /**
     * Make sure user sees public contributions of non member spaces in another profile stream
     *
     * @throws Exception
     */
    public function testUserSeesPublicSpacePostAsMember(): void
    {
        $post = $this->createPost(Space::findOne(3), Content::VISIBILITY_PUBLIC);

        // User2 is not member of space3
        $this->becomeUser('User2');

        $result = $this->createQuery(true)->all();
        $this->assertCount(1, $result);
        $this->assertEquals($post->content->id, $result[0]->id);
    }

    /**
     * Make sure a guest sees only contributions in Spaces and on profiles which are visible for guests
     *
     * @throws Exception
     */
    public function testGuestSeesOnlyContributionsVisibleForGuests(): void
    {
        $this->user->updateAttributes(['visibility' => User::VISIBILITY_ALL]);
        $otherProfile = User::findOne(['username' => 'User2']);
        $this->assertEquals(User::VISIBILITY_REGISTERED_ONLY, $otherProfile->visibility);
        $registeredOnlySpace = Space::findOne(2);
        $registeredOnlySpace->updateAttributes(['visibility' => Space::VISIBILITY_REGISTERED_ONLY]);
        $guestSpace = Space::findOne(3);
        $this->assertEquals(Space::VISIBILITY_ALL, $guestSpace->visibility);
        $this->allowGuestAccess();

        $guestSpacePost = $this->createPost($guestSpace, Content::VISIBILITY_PUBLIC);
        $this->createPost($guestSpace, Content::VISIBILITY_PRIVATE);
        $this->createPost($registeredOnlySpace, Content::VISIBILITY_PUBLIC);
        $profilePost = $this->createProfilePost(Content::VISIBILITY_PUBLIC);
        $this->createProfilePost(Content::VISIBILITY_PRIVATE);
        $this->createPost($otherProfile, Content::VISIBILITY_PUBLIC);

        $this->logout();

        $contentIds = array_map(static fn(Content $content) => $content->id, $this->createQuery(false)->all());
        sort($contentIds);
        $this->assertEquals([$guestSpacePost->content->id, $profilePost->content->id], $contentIds);
    }

}
