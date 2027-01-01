<?php

namespace tests\codeception\unit\modules\like;

use humhub\modules\like\models\Like;
use humhub\modules\like\services\LikeService;
use humhub\modules\post\models\Post;
use humhub\modules\user\models\User;
use humhub\tests\codeception\unit\components\MutexMock;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;

class LikeServiceTest extends HumHubDbTestCase
{
    public function testConstructWithExplicitUser()
    {
        $this->becomeUser('User1');
        $post = Post::findOne(['id' => 1]);
        $this->assertTrue((new LikeService($post))->like());

        // A service for another, explicitly passed user must not report the
        // session user's like
        $serviceForOther = new LikeService($post, User::findOne(['username' => 'User2']));
        $this->assertFalse($serviceForOther->hasLiked());

        $serviceForLiker = new LikeService($post, User::findOne(['username' => 'User1']));
        $this->assertTrue($serviceForLiker->hasLiked());
    }

    public function testLikeRunsUnderMutex()
    {
        $mutex = new MutexMock();
        Yii::$app->set('mutex', $mutex);

        $this->becomeUser('User1');
        $post = Post::findOne(['id' => 1]);

        $this->assertTrue((new LikeService($post))->like());

        $this->assertCount(1, $mutex->acquiredLocks);
        $this->assertStringContainsString((string)$post->content->id, $mutex->acquiredLocks[0]);
        $this->assertEquals($mutex->acquiredLocks, $mutex->releasedLocks);
    }

    /**
     * A like on the content itself stores NULL in `content_addon_record_id`, and
     * MySQL/MariaDB treat NULLs in a unique index as distinct — so the unique
     * index on `like` cannot catch a concurrent duplicate here. The lock and the
     * re-check inside it have to.
     */
    public function testSkipsLikeWhenConcurrentlyCreated()
    {
        $this->becomeUser('User1');
        $post = Post::findOne(['id' => 1]);
        $userId = Yii::$app->user->id;

        // Simulate a concurrent request that created the like while this one
        // was still waiting for the lock
        $mutex = new MutexMock();
        $mutex->onAcquire = function () use ($post, $userId) {
            Yii::$app->db->createCommand()->insert(Like::tableName(), [
                'content_id' => $post->content->id,
                'content_addon_record_id' => null,
                'created_at' => date('Y-m-d H:i:s'),
                'created_by' => $userId,
            ])->execute();
        };
        Yii::$app->set('mutex', $mutex);

        $this->assertFalse((new LikeService($post))->like());

        $this->assertEquals(1, Like::find()
            ->where(['content_id' => $post->content->id, 'created_by' => $userId])
            ->andWhere('content_addon_record_id IS NULL')
            ->count());
    }

    public function testLikesWhenMutexUnavailable()
    {
        $mutex = new MutexMock(['available' => false]);
        Yii::$app->set('mutex', $mutex);

        $this->becomeUser('User1');
        $post = Post::findOne(['id' => 1]);

        // Even without the lock the like must be created, but a lock that was
        // never acquired must not be released
        $this->assertTrue((new LikeService($post))->like());
        $this->assertCount(1, $mutex->acquiredLocks);
        $this->assertCount(0, $mutex->releasedLocks);
    }

    /**
     * The name of a single other liker must be separated from the text in every
     * language, not only where the translation keeps a leading space.
     */
    public function testLikeTitleTextOfSingleOtherUser()
    {
        $post = Post::findOne(['id' => 1]);
        $this->becomeUser('User2');
        $this->assertTrue((new LikeService($post))->like());
        $likerName = Yii::$app->user->identity->displayName;

        $this->becomeUser('User1');
        $this->assertEquals($likerName . ' likes this.', (new LikeService($post))->generateLikeTitleText());

        $currentLanguage = Yii::$app->language;
        Yii::$app->setLanguage('de');
        try {
            $this->assertEquals($likerName . ' gefällt das.', (new LikeService($post))->generateLikeTitleText());
        } finally {
            Yii::$app->setLanguage($currentLanguage);
        }
    }

    public function testUserListOnlyContainsVisibleUsers()
    {
        $post = Post::findOne(['id' => 1]);
        foreach (['User1', 'User2', 'User3'] as $username) {
            $this->becomeUser($username);
            $this->assertTrue((new LikeService($post))->like());
        }

        User::updateAll(['visibility' => User::VISIBILITY_HIDDEN], ['username' => 'User2']);
        User::updateAll(['status' => User::STATUS_DISABLED], ['username' => 'User3']);

        $this->becomeUser('User1');
        $service = new LikeService($post);

        $usernames = array_map(fn(User $user) => $user->username, $service->getUserQuery()->all());
        $this->assertEquals(['User1'], $usernames);
        // The counter still counts all likes, the likes of the users who are not shown are only counted
        $this->assertEquals(3, $service->getCount());
        $this->assertEquals("You\nand 2 more like this.", $service->generateLikeTitleText());
    }

    public function testLikeTitleTextOnlyCountsUsersWhoAreNotVisible()
    {
        $post = Post::findOne(['id' => 1]);
        foreach (['User2', 'User3'] as $username) {
            $this->becomeUser($username);
            $this->assertTrue((new LikeService($post))->like());
        }
        User::updateAll(['visibility' => User::VISIBILITY_HIDDEN], ['username' => 'User3']);

        $this->becomeUser('User1');
        $displayName = User::findOne(['username' => 'User2'])->displayName;
        $this->assertEquals($displayName . "\nand 1 more like this.", (new LikeService($post))->generateLikeTitleText());

        User::updateAll(['visibility' => User::VISIBILITY_HIDDEN], ['username' => 'User2']);
        $this->assertEquals('2 users like this.', (new LikeService($post))->generateLikeTitleText());

        User::updateAll(['status' => User::STATUS_DISABLED], ['username' => 'User3']);
        Like::deleteAll(['created_by' => User::findOne(['username' => 'User3'])->id]);
        $this->assertEquals('1 user likes this.', (new LikeService($post))->generateLikeTitleText());
    }

    public function testGuestOnlySeesUsersVisibleToEveryone()
    {
        $post = Post::findOne(['id' => 1]);
        foreach (['User1', 'User2'] as $username) {
            $this->becomeUser($username);
            $this->assertTrue((new LikeService($post))->like());
        }
        User::updateAll(['visibility' => User::VISIBILITY_ALL], ['username' => 'User1']);
        User::updateAll(['visibility' => User::VISIBILITY_REGISTERED_ONLY], ['username' => 'User2']);

        $this->logout();
        $usernames = array_map(fn(User $user) => $user->username, (new LikeService($post))->getUserQuery()->all());
        $this->assertEquals(['User1'], $usernames);

        $this->becomeUser('User3');
        $usernames = array_map(fn(User $user) => $user->username, (new LikeService($post))->getUserQuery()->all());
        sort($usernames);
        $this->assertEquals(['User1', 'User2'], $usernames);
    }

    public function testUserListShowsHiddenUsersToUserManagers()
    {
        $post = Post::findOne(['id' => 1]);
        $this->becomeUser('User2');
        $this->assertTrue((new LikeService($post))->like());
        User::updateAll(['visibility' => User::VISIBILITY_HIDDEN], ['username' => 'User2']);

        $this->becomeUser('Admin');
        $usernames = array_map(fn(User $user) => $user->username, (new LikeService($post))->getUserQuery()->all());
        $this->assertEquals(['User2'], $usernames);
    }
}
