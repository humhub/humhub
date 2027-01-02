<?php

declare(strict_types=1);

namespace tests\codeception\unit\modules\like;

use humhub\models\RecordMap;
use humhub\modules\comment\models\Comment;
use humhub\modules\content\models\ContentContainerBlockedUsers;
use humhub\modules\like\models\Like;
use humhub\modules\like\services\LikeService;
use humhub\modules\post\models\Post;
use humhub\modules\user\models\User;
use humhub\tests\codeception\unit\components\MutexMock;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;

class LikeServiceTest extends HumHubDbTestCase
{
    public function testConstructWithExplicitUser(): void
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

    public function testLikeRunsUnderMutex(): void
    {
        $mutex = new MutexMock();
        Yii::$app->set('mutex', $mutex);

        $this->becomeUser('User1');
        $post = Post::findOne(['id' => 1]);

        $this->assertTrue((new LikeService($post))->like());

        // The like notification's delivery jobs take locks of their own
        $likeLocks = $this->likeLocks($mutex->acquiredLocks);
        $this->assertCount(1, $likeLocks);
        $this->assertStringContainsString((string)$post->content->id, $likeLocks[0]);
        $this->assertEquals($likeLocks, $this->likeLocks($mutex->releasedLocks));
        // every lock taken, also by the delivery jobs, is released
        $this->assertEqualsCanonicalizing($mutex->acquiredLocks, $mutex->releasedLocks);
    }

    /**
     * A like on the content itself stores NULL in `content_addon_record_id`, and
     * MySQL/MariaDB treat NULLs in a unique index as distinct — so the unique
     * index on `like` cannot catch a concurrent duplicate here. The lock and the
     * re-check inside it have to.
     */
    public function testSkipsLikeWhenConcurrentlyCreated(): void
    {
        $this->becomeUser('User1');
        $post = Post::findOne(['id' => 1]);
        $userId = Yii::$app->user->id;

        // Simulate a concurrent request that created the like while this one
        // was still waiting for the lock
        $mutex = new MutexMock();
        $mutex->onAcquire = function () use ($post, $userId): void {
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

    public function testLikesWhenMutexUnavailable(): void
    {
        $mutex = new MutexMock(['available' => false]);
        Yii::$app->set('mutex', $mutex);

        $this->becomeUser('User1');
        $post = Post::findOne(['id' => 1]);

        // Even without the lock the like must be created, but a lock that was
        // never acquired must not be released
        $this->assertTrue((new LikeService($post))->like());
        $this->assertCount(1, $this->likeLocks($mutex->acquiredLocks));
        $this->assertCount(0, $this->likeLocks($mutex->releasedLocks));
    }

    public function testLikeCannotBeLiked(): void
    {
        $this->becomeUser('User1');

        // Post 10 is a public Post in Space 2, User1 is a member there
        $comment = new Comment(['message' => 'Test comment', 'content_id' => Post::findOne(['id' => 10])->content->id]);
        $this->assertTrue($comment->save());

        $this->assertTrue((new LikeService($comment))->canLike());
        $this->assertTrue((new LikeService($comment))->like());
        $like = Like::findOne(['content_addon_record_id' => RecordMap::getId($comment), 'created_by' => Yii::$app->user->id]);
        $this->assertInstanceOf(Like::class, $like);

        $likeService = new LikeService($like);
        $this->assertFalse($likeService->canLike());
        $this->assertFalse($likeService->like());
        $this->assertFalse(Like::find()->where(['content_addon_record_id' => RecordMap::getId($like)])->exists());
    }

    public function testBlockedUserCannotLike(): void
    {
        $user1 = User::findOne(['username' => 'User1']);

        // Public posts in Space 1, where User1 is not a member, and on the profile of User2
        foreach ([Post::findOne(['id' => 7]), Post::findOne(['id' => 6])] as $post) {
            $this->becomeUser('User3');
            $comment = new Comment(['message' => 'Test comment', 'content_id' => $post->content->id]);
            $this->assertTrue($comment->save());

            $this->becomeUser('User1');
            $this->assertTrue((new LikeService($post))->canLike());
            $this->assertTrue((new LikeService($comment))->canLike());

            $this->becomeUser('Admin');
            ContentContainerBlockedUsers::updateByContainer($post->content->container, [$user1->guid]);

            $this->becomeUser('User1');
            $this->assertFalse((new LikeService($post))->canLike());
            $this->assertFalse((new LikeService($comment))->canLike());
            $this->becomeUser('User3');
            $this->assertFalse((new LikeService($post, $user1))->canLike());

            // Other users are not affected
            $this->assertTrue((new LikeService($post))->canLike());
        }
    }

    /**
     * @param string[] $locks
     * @return string[] the locks of the like service only
     */
    private function likeLocks(array $locks): array
    {
        return array_values(array_filter($locks, fn(string $lock): bool => str_starts_with($lock, 'like.')));
    }

    public function testUserListOnlyContainsVisibleUsers(): void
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
        $this->assertSame(3, $service->getCount());
    }

    public function testGuestOnlySeesUsersVisibleToEveryone(): void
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

    public function testUserListShowsHiddenUsersToUserManagers(): void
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
